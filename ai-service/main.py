"""MODINOSE RED AI service (FastAPI).
Run:  pip install -r requirements.txt
      set ANTHROPIC_API_KEY=your_key      (PowerShell: $env:ANTHROPIC_API_KEY="your_key")
      uvicorn main:app --port 8000
Optional: set MODEL to override the vision model (default below).
"""
import os, json, re
from typing import List
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel
import anthropic

MODEL = os.environ.get("MODEL", "claude-sonnet-5-5")
app = FastAPI(title="MODINOSE RED AI")
client = None

class Img(BaseModel):
    angle: str = "unknown"
    mime: str
    b64: str

class Req(BaseModel):
    images: List[Img]

IDENTIFY = """You identify cars from photographs for an enthusiast garage app.
Return ONLY a JSON object, no prose, with exactly these keys:
make, model, generation, year_estimate (string like "2016-2019"), body_type, color,
visible_modifications (array of short strings, empty if none),
confidence (object with integer 0-100 for: make, model, generation, year),
notes (string).
Rules: use null for anything you cannot see or are unsure about. Never guess engine, trim or
mechanical specs from exterior photos. Be honest: low confidence is better than a confident guess."""

INSPECT = """You inspect car photographs for VISIBLE condition only.
Return ONLY a JSON object: {"findings":[{"issue","description","severity" ("low"|"medium"|"high"),
"recommended_inspection","suggested_repair","location"}],"summary":"..."}.
Look for scratches, dents, rust, paint damage, exterior damage, tyre wear, visible engine-bay
components and lit dashboard warning lights. If nothing is visible return an empty findings array.
You cannot detect hidden mechanical faults from photos: never claim to, and say so in the summary
when relevant. Severity is only an estimate."""

def run(system: str, req: Req):
    global client
    if not os.environ.get("ANTHROPIC_API_KEY"):
        raise HTTPException(500, "ANTHROPIC_API_KEY is not set for the AI service.")
    if not req.images or len(req.images) > 6:
        raise HTTPException(422, "Send 1 to 6 images.")
    client = client or anthropic.Anthropic()
    content = []
    for im in req.images:
        content.append({"type": "text", "text": f"Photo angle: {im.angle}"})
        content.append({"type": "image", "source": {"type": "base64", "media_type": im.mime, "data": im.b64}})
    content.append({"type": "text", "text": "Analyse these photos and answer with the JSON object only."})
    try:
        msg = client.messages.create(model=MODEL, max_tokens=1500, system=system,
                                     messages=[{"role": "user", "content": content}])
    except Exception as e:
        raise HTTPException(502, f"AI provider error: {e}")
    text = "".join(b.text for b in msg.content if getattr(b, "type", "") == "text")
    text = re.sub(r"^```(?:json)?|```$", "", text.strip(), flags=re.M).strip()
    try:
        return json.loads(text)
    except json.JSONDecodeError:
        raise HTTPException(502, "The model did not return valid JSON. Try again.")

@app.get("/health")
def health():
    return {"ok": True, "model": MODEL}

@app.post("/identify")
def identify(req: Req):
    return run(IDENTIFY, req)

@app.post("/inspect")
def inspect(req: Req):
    return run(INSPECT, req)
