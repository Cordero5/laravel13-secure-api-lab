# Laboratory Activity: Refactoring Laravel Controllers Using Service Classes

**Subject:** Integrative Programming 2
**Framework:** Laravel 13

---

## B.1 Group Information

- **Group Number:** Team 2
- **Group Members:** COLDURA, MARY JOY · CORDERO, ALFRED
- **Name of the Laravel System:** BoardingHouseManagementSystem
- **Section:** BSICT-3B

---

## B.2 Controller Inventory

All application controllers, their corresponding service classes, and whether each was refactored. `Controller.php` is the framework base class, not an application controller — it is excluded.

| Controller Name | Corresponding Service Class | Refactored? |
|---|---|---|
| `Admin\AuthController` | — (no business logic; web session auth only) | No |
| `Admin\DashboardController` | `DashboardService` | Yes |
| `Admin\RoomController` | `RoomService` | Yes |
| `Admin\TenantController` | `TenantService`, `RoomService` | Yes |
| `Admin\PaymentController` | `PaymentService` | Yes |
| `Admin\CheckInController` | `CheckInService`, `RoomService` | Yes |
| `Admin\HouseRuleController` | `HouseRuleService` | Yes |
| `Admin\AnnouncementController` | `AnnouncementService` | Yes |
| `Api\AuthController` | `AuthService` | Yes |
| `Api\RoomController` | `RoomService` | Yes |
| `Api\TenantController` | `TenantService` | Yes |
| `Api\PaymentController` | `PaymentService` | Yes |
| `Api\CheckInController` | `CheckInService` | Yes |
| `Api\HouseRuleController` | `HouseRuleService` | Yes |
| `Api\AnnouncementController` | `AnnouncementService` | Yes |
| `Api\AuthorizationController` | `DashboardService`, `RoomService` | Yes |
| `HouseController` | `RoomService` | Yes |
| `Tenant\AuthController` | — (no business logic; web session auth only) | No |

### Why the two auth controllers need no service

`Admin\AuthController` and `Tenant\AuthController` contain only:
- `Auth::attempt($credentials + ['role' => ...])` — framework authentication fused to the request/session, plus a single role-column filter.
- Session `regenerate()`, `invalidate()`, `regenerateToken()` and redirects — pure HTTP concerns.

There is **no business logic** to extract: no model mutation, no transaction, no derived state, no cross-entity coordination. A service class would be a pass-through that merely duplicates the controller. Per Requirement 8, these are documented as not requiring a service class.

---

## B.3 Guide Questions

### 1. What is the purpose of a service class in Laravel?

A service class is a plain PHP class that holds the application's business logic — database queries, record creation/updating/deletion, calculations, business rules, data transformation, and coordination of multiple database operations — separate from the HTTP layer. It lets a controller focus on its own job (receiving the request, validating input, checking authorization, returning a response) while the reusable, testable operations live in one place that many controllers can share.

### 2. Why should business logic not be placed entirely inside a controller?

A controller that contains all business logic becomes hard to maintain, reuse, and test. The same operation (for example, the room-capacity rule) ends up duplicated across the admin web surface and the JSON API surface, so a change has to be made in two places and the two copies can drift apart. Business logic in a controller is also tied to the HTTP request, so it cannot be reused by a console command, a background job, or a unit test without simulating a full request.

### 3. What is dependency injection, and how did your group use it in this activity?

Dependency injection is passing an object's dependencies into it rather than having it construct them itself. In this activity, every refactored controller declares its service in a constructor:

```php
public function __construct(
    protected RoomService $roomService,
    protected TenantService $tenantService,
) {}
```

Laravel's container resolves the concrete service classes automatically (the only dependency between services is `AnnouncementService` → `FcmService`), so no service provider registration was needed. Controllers now call `$this->roomService->all()`, `$this->tenantService->validated(...)`, etc., instead of containing that logic directly.

### 4. What changes did your group make to the controllers after refactoring?

- Moved queries, model CRUD, calculations, business rules, data shaping, transactions, and FCM push coordination out of the controllers into the eight service classes.
- Replaced the moved code with calls to the injected service methods.
- Deleted the now-dead private helper methods (`validated()`, `present()`, `releaseRoom()`) and unused `use` imports (`Validator`, `Rule`, `DB`, `Hash`, `Str`, unused models).
- Kept request validation entry, authorization checks (403/404 guards), HTTP responses, flash messages, and redirects in the controllers.
- Left `Admin\AuthController` and `Tenant\AuthController` unchanged (no business logic to extract).

### 5. What challenges did your group encounter during the refactoring process, and how did you resolve them?

- **Duplicated logic across the admin (web) and API (JSON) surfaces.** The same validation rules and business rules existed in both `Admin\*` and `Api\*` controllers. We consolidated them into single shared service methods (for example `RoomService::validated()`, `TenantService::validated()`, `CheckInService`'s capacity and single-active-check-in gates) so both surfaces call one implementation and the rules can never drift.
- **Preserving exact behavior.** Some Api paths intentionally differ from their admin counterparts (for example, the API check-in delete does not release the room, and the API tenant store has a duplicate-tenant conflict rule). We kept those differences as separate service methods (`destroyForApi()`, `createForApi()`) rather than forcing one shared path and silently changing behavior.
- **Keeping the response and validation identical.** Every validation method still calls `Validator::make(...)->validate()`, which throws the same `ValidationException` → unchanged 422 JSON (API) or redirect-with-errors (web). Status codes (200/201/403/404/409), flash message strings, and redirect routes were copied verbatim into the controllers.

### 6. How did your group verify that the system still works after refactoring?

- `php -l` (lint) passed on all eight service classes and all refactored controllers.
- `php artisan test` passed: **8 tests, 27 assertions** — covering guest redirects, tenant access denial on admin pages, API 401/403, the shared `/house/rooms` page for both roles (confirming the room-occupancy presentation still prints `1 slot(s) available`), and tenant deletion (which still removes the login account and tokens while preserving payment and check-in history).
- A container-resolution check confirmed all 26 classes (8 services + 16 refactored controllers + 2 untouched auth controllers) resolve through `app()`, proving the dependency-injection wiring is correct.

---

## B.4 Group Reflection

Separating business logic into service classes improved the organization and maintainability of our Laravel system by giving each responsibility a single home. The room-capacity rule, the check-in room-release logic, the dashboard aggregations, and the announcement push flow are now each defined once and reused by every surface that needs them, instead of being duplicated between the admin panel and the mobile API. Controllers became thin and readable — they handle the request, authorize the caller, and return a response, while the service classes own the operations and business rules. The result is easier to test in isolation, easier to change in one place, and much less likely to have two copies of a rule drift apart as the system grows.
