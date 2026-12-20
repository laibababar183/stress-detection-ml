from pathlib import Path
import joblib
import numpy as np
import pandas as pd
from flask import Flask, jsonify, request

BASE = Path(__file__).resolve().parent
BUNDLE = joblib.load(BASE / "models/model_bundle.joblib")
MODEL = BUNDLE["pipeline"]
FEATURES = BUNDLE["features"]
TASK = BUNDLE.get("task", "classification")
app = Flask(__name__)


@app.after_request
def add_cors(response):
    response.headers["Access-Control-Allow-Origin"] = "*"
    response.headers["Access-Control-Allow-Headers"] = "Content-Type"
    response.headers["Access-Control-Allow-Methods"] = "GET, POST, OPTIONS"
    return response


def compute_novelty_insights(data: dict, prediction: str, probs: list, classes: list):
    # 1. Stress Severity Index (0-100) weighted by predicted class probabilities
    weights = {"no stress": 10.0, "interruption": 60.0, "time pressure": 95.0}
    severity_score = 0.0
    for cls, prob in zip(classes, probs):
        severity_score += weights.get(str(cls).lower(), 50.0) * prob
    severity_score = round(min(max(severity_score, 0.0), 100.0), 1)

    if severity_score < 35:
        severity_level = "Low (Relaxed Baseline)"
    elif severity_score < 70:
        severity_level = "Moderate (Cognitive Load)"
    else:
        severity_level = "High (Acute Stress)"

    # 2. Explainable AI (XAI): Feature Attribution from Decision Tree importances
    estimator = MODEL.steps[-1][1] if hasattr(MODEL, "steps") else MODEL
    importances = getattr(estimator, "feature_importances_", None)
    if importances is None or len(importances) != len(FEATURES):
        importances = np.ones(len(FEATURES)) / len(FEATURES)

    # Normal physiological reference baselines (ms)
    baselines = {"MEAN_RR": 850.0, "SDRR": 75.0, "RMSSD": 55.0}
    raw_scores = []
    for feat, imp in zip(FEATURES, importances):
        val = float(data[feat])
        base = baselines.get(feat.upper(), val if val != 0 else 1.0)
        deviation = abs(val - base) / base
        raw_scores.append((feat, val, float(imp) * (1.0 + deviation)))

    total_attr = sum(s[2] for s in raw_scores) or 1.0
    attributions = [
        {"feature": f, "value": v, "contribution": round((s / total_attr) * 100, 1)}
        for f, v, s in sorted(raw_scores, key=lambda x: x[2], reverse=True)
    ]

    top_feat = attributions[0]["feature"]
    top_val = attributions[0]["value"]
    explanation = (
        f"Primary trigger: {top_feat} ({top_val} ms) contributed "
        f"{attributions[0]['contribution']}% to the '{prediction}' classification."
    )

    # 3. Actionable Recommendation Engine
    pred_lower = str(prediction).lower()
    if "time" in pred_lower:
        recommendation = "High acute stress detected: Take a 3-minute box-breathing break (4s inhale, 4s hold, 4s exhale) and prioritize one task."
    elif "interruption" in pred_lower:
        recommendation = "Task-switching fatigue detected: Mute non-urgent notifications for 20 minutes to restore cognitive focus."
    else:
        recommendation = "Autonomic balance is healthy: Maintain current posture, hydration, and regular micro-breaks."

    return {
        "severity_score": severity_score,
        "severity_level": severity_level,
        "explanation": explanation,
        "attributions": attributions,
        "recommendation": recommendation,
    }


@app.get("/health")
def health():
    return jsonify(status="ok", features=len(FEATURES), task=TASK)


@app.route("/predict", methods=["POST", "OPTIONS"])
def predict():
    if request.method == "OPTIONS":
        return ("", 204)
    data = request.get_json(silent=True)
    if not isinstance(data, dict):
        return jsonify(error="Expected a JSON object"), 400
    missing = [f for f in FEATURES if f not in data]
    extra = [f for f in data if f not in FEATURES]
    if missing or extra:
        return jsonify(error="Input schema mismatch", missing=missing, extra=extra), 400
    frame = pd.DataFrame([[data[f] for f in FEATURES]], columns=FEATURES)
    try:
        prediction = MODEL.predict(frame)[0]
        prediction = prediction.item() if hasattr(prediction, "item") else prediction
        result = {
            "prediction": prediction,
            "task": TASK,
            "disclaimer": "Research/teaching prototype only.",
        }
        if TASK == "classification" and hasattr(MODEL, "predict_proba"):
            probs = MODEL.predict_proba(frame)[0].tolist()
            classes = [str(c) for c in MODEL.classes_]
            result["probabilities"] = probs
            result["classes"] = classes
            result.update(compute_novelty_insights(data, str(prediction), probs, classes))
        return jsonify(result)
    except (ValueError, TypeError) as exc:
        return jsonify(error="Invalid input", detail=str(exc)), 400
    except Exception:
        app.logger.exception("Prediction failed")
        return jsonify(error="Prediction processing failed"), 500


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000, debug=False)
