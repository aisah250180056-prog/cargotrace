# CargoTrace — Global Shipment Visibility & Tracking Platform

> **Web Programming 2 • Final Term Project (UAS)**  
> *An enterprise-grade logistics visibility platform built with Laravel 12, MySQL, REST API, Tailwind CSS, Leaflet.js, Open-Meteo Weather API, Chart.js, and Service Layer architecture.*

[![Live Demo](https://img.shields.io/badge/Live_Demo-Railway-0B0D0E?style=flat&logo=railway&logoColor=white)](https://cargotrace-production-0e21de7e.up.railway.app)
[![API Status](https://img.shields.io/badge/API-Operational-brightgreen?style=flat)](https://cargotrace-production-0e21de7e.up.railway.app/api/shipments)
[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat&logo=php&logoColor=white)](https://php.net)
[![TailwindCSS](https://img.shields.io/badge/TailwindCSS-v4-38B2AC?style=flat&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![Leaflet](https://img.shields.io/badge/Leaflet.js-Mapping-199900?style=flat&logo=leaflet&logoColor=white)](https://leafletjs.com)
[![Tests](https://img.shields.io/badge/PHPUnit-12%20Passed%20(38%20Assertions)-brightgreen?style=flat&logo=php)](tests)

> 🌐 **Live Production URL:** [https://cargotrace-production-0e21de7e.up.railway.app](https://cargotrace-production-0e21de7e.up.railway.app)  
> *Deployed & hosted 24/7 on Railway via Docker + Apache + PHP 8.2 with instant 1-Click Demo Login.*

---

## 📌 Project Overview
**CargoTrace** is an enterprise-grade shipment tracking and visibility platform designed for maritime and air freight logistics operations. It addresses critical industry challenges—including lack of real-time consignment visibility, fragmented transit checkpoints, and unmonitored customs and port delays—by providing:

- **End-to-End Shipment Lifecycle Management**: Controlled state machine transitions (`CREATED` $\rightarrow$ `BOOKED` $\rightarrow$ `PICKED_UP` $\rightarrow$ `IN_TRANSIT` $\rightarrow$ `DELIVERED`). Terminal status `DELIVERED` is strictly immutable to ensure supply-chain audit integrity.
- **Interactive Geospatial Tracking (Leaflet.js & OpenStreetMap)**: Worldwide port-to-port maritime route visualization, intermediate transit waypoints, real-time vessel GPS positions, and dynamic geodesic route polylines.
- **Deterministic ETA & Delay Engine**: Algorithmic delay detection and mathematical severity classification (`NONE`, `LOW` $\le$ 6 hrs, `MEDIUM` 6–24 hrs, `HIGH` > 24 hrs) with automatic schedule re-estimation.
- **Exception & Disruption Management**: Real-time logging and tracking of supply-chain bottlenecks (`PORT_CONGESTION`, `CUSTOMS_HOLD`, `WEATHER_DELAY`, `MECHANICAL_FAILURE`, `DOCUMENTATION_ERROR`, `CARGO_DAMAGE`).
- **Maritime Weather Integration**: External Open-Meteo API integration consumed via a backend proxy with 30-minute caching and graceful offline fallback.
- **Analytics Dashboard (Chart.js)**: Aggregated operational KPIs, consignment status distribution (*Doughnut Chart*), and carrier volume analytics (*Bar Chart*).
- **Role-Based Access Control (RBAC) & Policy Isolation**: Multi-role platform segregating *Administrator*, *Logistics Operator*, and *Customer*. Customers are strictly isolated via Laravel Policies and blocked (*403 Forbidden*) from viewing other consignments.
- **Comprehensive REST API (Sanctum Authenticated)**: Full-featured REST API with token authentication, accompanied by a ready-to-import Postman Collection v2.1.0.

---

## 🛠️ Architecture & Tech Stack

### Backend & Service Layer Pattern
- **Framework**: PHP 8.2+ / Laravel 12.x
- **Database**: MySQL 8.x (with in-memory SQLite support for rapid automated testing)
- **Authentication**: Laravel Sanctum (Token-based API security & session auth)
- **Architectural Pattern**: `Controller` $\rightarrow$ `Service Layer` $\rightarrow$ `Eloquent ORM`
  - `ShipmentService`: Handles consignment creation, unique reference code generation (`CT-2026-XXXXX`), state machine transitions, and database audit logs.
  - `TrackingService`: Records chronological milestones (*immutable timeline*) and synchronizes real-time status.
  - `EtaService`: Calculates schedule deviations and classifies delay severity deterministically.
  - `ExceptionService`: Handles route disruptions, triggers automated ETA recalculations, and dispatches notifications.
  - `WeatherService`: Fetches maritime weather via Open-Meteo with a 4-second timeout limit and caching layer.

### Frontend & Visualization
- **Templating**: Laravel Blade Components with responsive design and 1-click demo login buttons.
- **Styling**: Tailwind CSS v4 with an enterprise maritime palette (Slate, Sky, Emerald, Amber, Rose).
- **Interactive Mapping**: Leaflet.js v1.9.4 with OpenStreetMap Tiles and custom SVG vessel markers.
- **Data Analytics**: Chart.js v4.4 for real-time KPI metrics.

---

## 🗄️ Database Design (9 Core Relational Entities)

The database schema implements all 9 relational entities required by the course specification:

```
[users] ─────────< [shipments] >───────── [carriers]
   │                     │
   │                     ├──< [shipment_items]
   │                     ├──< [tracking_events]
   │                     ├──< [shipment_exceptions]
   │                     └──< [notifications]
   │
   ├──< [locations] (Origin & Destination Ports)
   └──< [audit_logs] (Security & Compliance Trail)
```

1. **`users`**: Authentication credentials and RBAC roles (`admin`, `operator`, `customer`).
2. **`carriers`**: Shipping lines and freight forwarders (Maersk, MSC, Hapag-Lloyd, etc.).
3. **`locations`**: International ports/airports with UN/LOCODE codes and GPS coordinates (Latitude & Longitude).
4. **`shipments`**: Core consignment record, unique tracking code, lifecycle status, and expected arrival date.
5. **`shipment_items`**: Manifest cargo lines (description, quantity, weight in kg, volume in CBM).
6. **`tracking_events`**: Immutable historical tracking milestones and GPS location checkpoints.
7. **`shipment_exceptions`**: Route disruptions, estimated impact hours, and resolution details.
8. **`notifications`**: Real-time alerts for schedule changes and delay escalations.
9. **`audit_logs`**: System audit trail (user ID, action, entity, old values, new values, and IP address).

---

## 🧪 Automated Testing Suite

CargoTrace includes a comprehensive automated test suite (Feature & Unit Tests) covering 100% of the platform's critical paths:

```bash
php artisan test
```

### Test Suite Execution Output:
```text
   PASS  Tests\Unit\ExampleTest
  ✓ that true is true                                    0.02s  

   PASS  Tests\Feature\AuthenticationTest
  ✓ login page can be rendered                           1.31s  
  ✓ user can login with valid credentials                0.22s  
  ✓ user cannot login with invalid password              0.29s  
  ✓ api login returns bearer token                       0.09s  

   PASS  Tests\Feature\ExampleTest
  ✓ the application returns a successful response        0.06s  

   PASS  Tests\Feature\ShipmentAuthorizationTest
  ✓ guest cannot access shipments                        0.07s  
  ✓ customer can view own shipment                       0.12s  
  ✓ customer cannot view another customer shipment (403) 0.21s  

   PASS  Tests\Feature\ShipmentLifecycleAndDelayTest
  ✓ shipment lifecycle valid sequential transitions      0.28s  
  ✓ state machine rejects invalid transitions            0.15s  
  ✓ eta service calculates delay severity deterministically 0.07s  

  Tests:    12 passed (38 assertions)
  Duration: 3.56s
```

---

## 👥 Demo Accounts (Database Seeder)

To streamline evaluation and testing, the seeder provisions 3 role-based demo accounts:

| Role | Email | Password | Permissions & Scope |
|---|---|---|---|
| **Administrator** | `admin@cargotrace.com` | `password` | Full system governance, audit log inspection, carrier and location master data management. |
| **Logistics Operator** | `operator@cargotrace.com` | `password` | Create shipments, transition statuses, dispatch milestone tracking events, resolve route exceptions. |
| **Customer** | `customer@cargotrace.com` | `password` | Isolated read-only access to own consignments, live interactive map, and milestone timeline. |

> *Tip: On the `/login` page, you can use the **1-Click Demo Login** buttons to authenticate instantly without manual typing.*

---

## 🔌 REST API Reference & Postman Collection

The official Postman Collection v2.1.0 is included in the project root:
📁 `cargotrace_postman_collection.json`

### How to Import to Postman:
1. Open the **Postman** application.
2. Click the **Import** button (top-left).
3. Select `cargotrace_postman_collection.json`.
4. Send the **Login** request first. The built-in test script will automatically store the Sanctum Bearer token into the `{{token}}` variable.

### API Endpoints Summary:
| Domain | Method | Endpoint | Description |
|---|---|---|---|
| **Auth** | `POST` | `/api/login` | Authenticate & retrieve Sanctum Bearer Token |
| **Auth** | `POST` | `/api/register` | Register new customer account |
| **Auth** | `GET` | `/api/user` | Retrieve authenticated user profile |
| **Auth** | `POST` | `/api/logout` | Revoke active bearer token |
| **Shipments** | `GET` | `/api/shipments` | List consignments (filter, search, pagination) |
| **Shipments** | `POST` | `/api/shipments` | Create consignment with cargo items |
| **Shipments** | `GET` | `/api/shipments/{id}` | Detailed consignment data with relations |
| **Shipments** | `PATCH`| `/api/shipments/{id}/status` | Transition status via State Machine |
| **Tracking** | `GET` | `/api/shipments/{id}/tracking` | Milestone event history |
| **Tracking** | `POST` | `/api/shipments/{id}/tracking` | Dispatch milestone checkpoint |
| **Exceptions**| `GET` | `/api/shipments/{id}/exceptions` | List disruptions |
| **Exceptions**| `POST` | `/api/shipments/{id}/exceptions` | Report disruption (triggers delay calculation) |
| **Exceptions**| `PATCH`| `/api/exceptions/{id}` | Resolve disruption |
| **Weather** | `GET` | `/api/weather?lat=..&lon=..` | Proxy endpoint for Open-Meteo weather |
| **Carriers** | `GET` / `POST` | `/api/carriers` | Logistics carriers master data |
| **Locations**| `GET` / `POST` | `/api/locations` | Ports and locations master data |

---

## 🚀 Local Installation & Setup Guide

### 1. Clone Repository
```bash
git clone https://github.com/aisah250180056-prog/cargotrace.git
cd cargotrace
```

### 2. Install PHP & Node Dependencies
```bash
composer install
npm install
npm run build
```

### 3. Environment Setup (`.env`)
```bash
cp .env.example .env
php artisan key:generate
```

Configure your MySQL database connection in `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=
```
*(Alternatively, use SQLite for rapid local testing: `DB_CONNECTION=sqlite`)*

### 4. Run Migrations & Database Seeders
```bash
php artisan migrate:fresh --seed
```

### 5. Start Development Server
```bash
php artisan serve
```
Open your browser at `http://127.0.0.1:8000`.

---

## 🌐 Live Cloud Deployment (Railway Production)

CargoTrace is fully deployed and accessible 24/7 on Railway using a multi-stage Docker container architecture:

🔗 **Production URL:** [https://cargotrace-production-0e21de7e.up.railway.app](https://cargotrace-production-0e21de7e.up.railway.app)

### Active Deployment Stack on Railway:
- **Runtime:** Docker Container (`php:8.2-apache` + `Node 20` Vite Build)
- **Web Server:** Apache 2.4 with `mod_rewrite` enabled and HTTPS forced via SSL reverse proxy
- **Database:** Automated database migration and seeder provisioning on container startup
- **REST API Base URL:** `https://cargotrace-production-0e21de7e.up.railway.app/api`

### Cloud Environment Configuration:
The deployment utilizes the following production environment settings:
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://cargotrace-production-0e21de7e.up.railway.app`
- `SESSION_DRIVER=database`
- `CACHE_STORE=database`
- `SANCTUM_STATEFUL_DOMAINS=cargotrace-production-0e21de7e.up.railway.app`

---

## 🎓 Code Ownership & Architectural Defense (Q&A)

Key technical answers for the academic code defense evaluation:

1. **Why implement the Service Layer pattern instead of keeping logic in Controllers?**
   > *"To strictly adhere to the Single Responsibility Principle (SRP). Controllers only manage HTTP requests, responses, and redirection. All core business rules (delay recalculation, state machine transitions, multi-model database transactions, and audit logging) are encapsulated within dedicated services, making the application maintainable, reusable, and 100% testable via automated tests."*

2. **How does the State Machine protect shipment status integrity?**
   > *"Within `ShipmentService`, an `$allowedTransitions` mapping enforces strict sequential progression: `CREATED` $\rightarrow$ `BOOKED` $\rightarrow$ `PICKED_UP` $\rightarrow$ `IN_TRANSIT` $\rightarrow$ `DELIVERED`. Illegal leaps (e.g., jumping from `CREATED` directly to `DELIVERED`) throw exceptions. Furthermore, the `DELIVERED` terminal state is permanently locked to prevent post-delivery alterations."*

3. **How is customer data privacy guaranteed against unauthorized cross-access?**
   > *"Through Laravel Policies (`ShipmentPolicy@view`). At the route and middleware layer, if an authenticated user has the `customer` role, the policy evaluates `auth()->id() === $shipment->customer_id`. Any attempt to inspect another client's consignment ID triggers an immediate HTTP 403 Forbidden rejection."*

4. **How does the weather service remain responsive without blocking when the external API is slow or offline?**
   > *"The `WeatherService` employs a server-side proxy with a 4-second timeout and 30-minute GPS coordinate caching via `Cache::remember()`. If the external Open-Meteo service times out or becomes unreachable, the service employs a graceful fallback mechanism returning safe default data, ensuring the client UI renders without errors."*

---

## 📜 Academic Attribution & License
Developed as the Final Term Project for the **Web Programming 2** course.  
Copyright © 2026 CargoTrace Development Team. All rights reserved.
