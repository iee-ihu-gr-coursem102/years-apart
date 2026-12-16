# Deployment

- Years Apart deploys to a single **Azure Ubuntu VM** with Docker Compose (`compose.yaml` + `compose.prod.yaml`). GitHub Actions runs Pint and the tests, builds the production `api` image, pushes it to GHCR, and the VM only pulls and restarts it. See `docs/architecture/04_devops_docker_frankenphp_azure.md` and `RUNBOOK.md`.
- Do not suggest Laravel Cloud, Forge, Vapor or other hosting platforms.
