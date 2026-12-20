# HRV Stress Detection ML System (Full-Stack DevOps Project)

**Author:** Laiba Babar (Roll No. 232030, BSSE-7-B)  
**Repository:** [laibababar183/stress-detection-ml](https://github.com/laibababar183/stress-detection-ml)  
**Live Frontend (GitHub Pages):** https://laibababar183.github.io/stress-detection-ml/

## CI/CD Pipelines Status

![Combined E2E Integration Gate](https://github.com/laibababar183/stress-detection-ml/actions/workflows/integration-e2e.yml/badge.svg)
![Full Stack Docker Build](https://github.com/laibababar183/stress-detection-ml/actions/workflows/docker-build.yml/badge.svg)
![Full-stack CI](https://github.com/laibababar183/stress-detection-ml/actions/workflows/ci.yml/badge.svg)
![Backend PHP CI](https://github.com/laibababar183/stress-detection-ml/actions/workflows/backend-ci.yml/badge.svg)
![Frontend Angular CI](https://github.com/laibababar183/stress-detection-ml/actions/workflows/frontend-ci.yml/badge.svg)
![Deploy Angular to GitHub Pages](https://github.com/laibababar183/stress-detection-ml/actions/workflows/pages.yml/badge.svg)

## System Architecture

A containerized three-tier microservice architecture for Heart Rate Variability (HRV) stress detection:

1. **Frontend (`frontend/`)**: Angular 19 web application (Port `4200`), automatically deployed to GitHub Pages.
2. **Backend API (`backend-php/`)**: PHP 8.2 REST gateway with Composer, PHPUnit, and PHPStan (Port `8080`).
3. **ML Microservice (`app.py` / `backend/`)**: Flask inference service serving the trained ML model (`model_bundle.joblib`).
4. **Orchestration & Automation**: Docker Compose multi-container setup with semantic tagging (`v1.0.0`) and Ansible playbooks (`ansible/`).

## Quick Start (Docker Compose)

```bash
# Clone the repository
git clone [https://github.com/laibababar183/stress-detection-ml.git](https://github.com/laibababar183/stress-detection-ml.git)
cd stress-detection-ml

# Build and start all services
docker compose up -d --build