# FeatherTracks

Bird breeding & aviary lifecycle management platform.

| Sub-project | Path        | Stack                                   |
| ----------- | ----------- | --------------------------------------- |
| Backend API | `backend/`  | Laravel 13, PHP 8.3+, PostgreSQL, Redis |
| Admin panel | `backend/`  | Filament v3 (mounted on the API app)    |
| Mobile app  | `mobile/`   | Flutter 3.x (iOS + Android)             |
| Infra       | `infra/`    | DigitalOcean, Cloudflare R2, Terraform  |
| Docs        | `docs/`     | Architecture, runbooks, ADRs            |

**Domain:** feathertracks.com
**Bundle ID:** `com.feathertracks.app`

## Getting started

See the README inside each sub-project for setup. The backend is the source of
truth for the data model; the mobile app and admin panel both consume its API.
