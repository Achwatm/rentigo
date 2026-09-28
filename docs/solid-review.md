# SOLID Review — `src/`

**Date**: 2026-09-28  
**Scope**: `src/` only (vendor/, migrations/, generated code and framework config excluded)  
**Reviewer**: Phase 1 audit → Phase 2 fixes complete

---

## Baseline (Phase 1)

| Check | Result |
|---|---|
| `make test` | ✅ 28/28 pass, 46 assertions |
| `make phpstan` | ✅ 0 errors (level 6) |

## After fixes (Phase 2)

| Check | Result |
|---|---|
| `make test` | ✅ 39/39 pass, 66 assertions (+11 unit tests for `UserCreationService`) |
| `make phpstan` | ✅ 0 errors (level 6) |
| Commit | `cb91a61` `refactor: extract UserCreationService to centralise user creation (F-1, F-2)` |

---

## Findings

### F-1 · SRP · Medium

| | |
|---|---|
| **Files** | `Controller/Public/RegisterController.php:43`, `Controller/Admin/ManagerManagementController.php:42`, `Controller/Manager/EmployeeManagementController.php:64`, `Command/CreateAdminCommand.php:40` |
| **Problem** | The same 7-step user-creation pipeline is inlined in four places: extract email/password from input → validate email format → validate password → check email uniqueness → `new User()` → `hashPassword()` → `persist()` + `flush()`. Only the role (and the optional supervisor) differs between calls. Because the logic is duplicated rather than centralised, a requirement change (e.g. stricter password policy, email normalisation, audit logging) must be applied in four places. This divergence has already caused an inconsistency: `RegisterController` enforces a 6-character minimum password (`strlen($password) < 6`), but `ManagerManagementController` and `EmployeeManagementController::createEmployee` do not, silently allowing shorter passwords for staff accounts. |
| **Proposed fix** | Extract `App\Service\UserCreationService` with a single method `createAndPersist(string $email, string $password, UserRole $role, ?User $supervisor = null): User`. The method encapsulates validation, uniqueness check, entity construction, password hashing, and persistence. Each controller/command calls it and converts the returned entity to a response. |
| **Estimated size** | ~1 new file (≈50 lines), ~80 lines removed from 4 existing files. Medium. |
| **Status** | ✅ Fixed in `cb91a61` |

---

### F-2 · DIP · Medium

| | |
|---|---|
| **Files** | `Controller/Public/RegisterController.php:46`, `Controller/Admin/ManagerManagementController.php:44`, `Controller/Manager/EmployeeManagementController.php:67,161`, `Command/CreateAdminCommand.php:27` |
| **Problem** | `EntityManagerInterface` (a Doctrine ORM infrastructure interface) is injected directly into three controllers and one command solely to call `persist()` and `flush()`. The application already has `UserRepository` as its own abstraction layer over Doctrine. By bypassing the repository for writes, controllers depend on two different Doctrine abstractions instead of one. If persistence is ever extracted to a `UserCreationService` (see F-1), this is resolved automatically. If F-1 is not fixed, the standalone fix is to add `save(User $user): void` to `UserRepository`, removing `EntityManagerInterface` from all four call-sites. |
| **Proposed fix** | If F-1 is approved: `UserCreationService` handles persistence internally, removing `EntityManagerInterface` from all four classes. If F-1 is not approved: add `UserRepository::save(User $user): void` wrapping `persist()` + `flush()`, and replace the four `$em->persist/flush` pairs with `$this->userRepository->save($user)`. |
| **Estimated size** | Covered by F-1 (no extra files). If standalone: ~5 lines added to `UserRepository`, ~8 lines changed across 4 files. Small. |
| **Status** | ✅ Fixed in `cb91a61` (resolved together with F-1 via `UserCreationService`) |

---

## Items Considered and Ruled Out

| File | Principle | Reason ruled out |
|---|---|---|
| `Entity/User.php` | SRP | Implements `UserInterface` and `PasswordAuthenticatedUserInterface` — both required by Symfony Security. These are not unrelated responsibilities; they express the same security contract. |
| `Entity/User.php` | DIP | ORM mapping annotations are a cross-cutting concern in Doctrine, not persistence logic. The entity holds no `EntityManager` reference. |
| `Repository/UserRepository.php` | SRP | `hasRole()` and `findBySupervisor()` are focused query methods over the same aggregate. Adding them to the repository is the correct Symfony/Doctrine pattern. |
| `Security/Voter/EmployeeVoter.php` | OCP | The `in_array([VIEW, EDIT])` check is the standard Voter pattern. Adding a new permission attribute follows the same path without modifying existing logic. |
| `Security/Voter/EmployeeVoter.php` | ISP/LSP | Properly extends `Voter<string, User>`. All inherited contracts are honoured. `supports()` narrows correctly before `voteOnAttribute()` is called. |
| `Controller/User/MeController.php` | SRP | One action, one responsibility. Genuinely thin controller. |
| `Controller/Employee/EmployeeController.php` | SRP | One action, one responsibility. Genuinely thin controller. |
| `Command/CreateAdminCommand.php` | SRP | The "only one admin" guard is specific to this command and non-reusable. Extracting it would create a wrapper around a single `count()` call with no gain. |
| All controllers | DIP | `UserPasswordHasherInterface` and `UserRepository` are injected as interfaces — appropriate. No wrapping is justified as there is only one implementation of each. |
| `Enum/UserRole.php` | OCP | A backed enum with four cases. Role-specific behaviour is handled by Symfony's `role_hierarchy` configuration, not by branching on enum values in code. No switch/if chains exist. |

---

## Dependency summary (for F-1 + F-2 combined)

```
Before                                  After
------                                  -----
RegisterController                      RegisterController
  → EntityManagerInterface (Doctrine)     → UserCreationService
  → UserPasswordHasherInterface           → (no Doctrine)
  → UserRepository

ManagerManagementController             ManagerManagementController
  → EntityManagerInterface (Doctrine)     → UserCreationService
  → UserPasswordHasherInterface           → (no Doctrine)
  → UserRepository

EmployeeManagementController            EmployeeManagementController
  → EntityManagerInterface (Doctrine) ×2  → UserCreationService (for createEmployee)
  → UserPasswordHasherInterface           → EntityManagerInterface (for updateEmployee only)
  → UserRepository                        → UserRepository

CreateAdminCommand                      CreateAdminCommand
  → EntityManagerInterface (Doctrine)     → UserCreationService
  → UserPasswordHasherInterface           → (no Doctrine)
  → UserRepository

                                        UserCreationService (new)
                                          → EntityManagerInterface
                                          → UserPasswordHasherInterface
                                          → UserRepository
```

Note: `EmployeeManagementController` still needs `EntityManagerInterface` after F-1+F-2, because `updateEmployee` calls `$em->flush()` to persist an email change on an already-tracked entity. That usage is appropriate — it is not user creation.
