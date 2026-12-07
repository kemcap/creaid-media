#!/usr/bin/env python3
"""Render a self-contained, approved customer offer; no deployment or network."""
import argparse
import json
from pathlib import Path

HERE = Path(__file__).resolve().parent
KINDS = ("seo", "social")
PLANS = ("Kompakt", "Plus", "Premium")
MARKER = '<script type="application/json" id="offer-config">null</script>'

def validate(c):
    if c.get("schemaVersion") != 1 or c.get("approved") is not True:
        raise ValueError("Freigabe und SchemaVersion 1 erforderlich.")
    for key in ("company", "offerDate", "priceSource", "personalLabel", "taxNote"):
        if not isinstance(c.get(key), str) or not c[key].strip():
            raise ValueError("Pflichtfeld fehlt: " + key)
    if not isinstance(c.get("contact"), str):
        raise ValueError("contact muss Text sein.")
    enabled = c.get("enabledServices")
    if not isinstance(enabled, list) or not enabled or len(set(enabled)) != len(enabled) or not set(enabled) <= set(KINDS):
        raise ValueError("Mindestens eine gültige Leistungskategorie erforderlich.")
    if type(c.get("validDays")) is not int or not 1 <= c["validDays"] <= 60:
        raise ValueError("Gültigkeit: 1–60 Tage.")
    if type(c.get("reverseCharge")) is not bool:
        raise ValueError("Steuerregel ausdrücklich auswählen.")
    if c.get("defaultTerm") not in (6,12) or c.get("defaultPayment") not in ("monthly","once"):
        raise ValueError("Ungültiges Vertragsmodell.")
    r = c["rules"]
    for rate in (r["combo"], r["personal"], r["term"]["6"], r["term"]["12"], r["payment"]["monthly"], r["payment"]["once"]):
        if type(rate) is not int or not 0 <= rate <= 100:
            raise ValueError("Rabatt muss 0–100 % sein.")
    if r["term"]["6"] != 0 or r["payment"]["monthly"] != 0:
        raise ValueError("V1.0 unterstützt Laufzeitrabatt für 12 Monate und Einmalzahlung.")
    for kind in KINDS:
        if c["defaultSelection"][kind] not in (*PLANS, None):
            raise ValueError("Ungültige Vorauswahl.")
        for plan in PLANS:
            p = c["packages"][kind][plan]
            if type(p.get("priceCents")) is not int or not 1 <= p["priceCents"] <= 100000000:
                raise ValueError("Freigegebener Paketpreis in Cent fehlt: " + kind + "/" + plan)
            if type(p.get("quantity")) is not int or not 1 <= p["quantity"] <= 100000:
                raise ValueError("Ungültige Leistungsmenge.")
            if not isinstance(p.get("quantityLabel"), str) or not p["quantityLabel"].strip():
                raise ValueError("Leistungsmenge als Text erforderlich.")
            if not isinstance(p.get("features"), list) or not p["features"] or any(not isinstance(x,str) or not x.strip() for x in p["features"]):
                raise ValueError("Leistungsbeschreibung vollständig angeben.")

def render(c):
    validate(c)
    template = (HERE / "master-template.html").read_text(encoding="utf-8")
    if template.count(MARKER) != 1:
        raise ValueError("Vorlagenmarker fehlt oder ist mehrfach vorhanden.")
    # Protect the JSON script element even for customer names containing markup.
    data = json.dumps(c, ensure_ascii=False, separators=(",", ":")).replace("&","\\u0026").replace("<","\\u003c").replace(">","\\u003e")
    return template.replace(MARKER, '<script type="application/json" id="offer-config">'+data+'</script>')

def self_test():
    c = json.loads((HERE / "config.example.json").read_text(encoding="utf-8"))
    try:
        render(c)
    except ValueError:
        pass
    else:
        raise AssertionError("Unapproved example must not render.")
    c.update(approved=True, company="Test <Kunde>", offerDate="Januar 2027", priceSource="Testdaten")
    for kind in KINDS:
        for plan in PLANS:
            c["packages"][kind][plan]["priceCents"] = 12345
    result = render(c)
    assert MARKER not in result and "Test <Kunde>" not in result and "Test \\u003cKunde\\u003e" in result
    assert '"personal":0' in result and '"reverseCharge":false' in result
    assert result.count('class="card" data-kind=') == 6
    assert "Pflegedienst MITTE" not in result
    print("Template validation and rendering self-test passed.")

if __name__ == "__main__":
    p = argparse.ArgumentParser()
    p.add_argument("config", nargs="?")
    p.add_argument("output", nargs="?")
    p.add_argument("--self-test", action="store_true")
    args = p.parse_args()
    if args.self_test:
        self_test()
    elif args.config and args.output:
        output = Path(args.output)
        # Refuse to overwrite an existing offer (immutable snapshot).
        with output.open("x", encoding="utf-8") as f:
            try:
                f.write(render(json.loads(Path(args.config).read_text(encoding="utf-8"))))
            except Exception:
                f.close()
                output.unlink()
                raise
    else:
        p.error("config und output erforderlich, oder --self-test")
