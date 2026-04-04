# Migration Plan: Replace `require_once` With Composer Autoload + Explicit Dependencies

## Goal

Convert the project from manual `require_once` loading to a structure that is:

- easier to debug
- easier for IDEs to understand
- safer for refactoring
- better at exposing missing classes, methods, and helper usage before runtime

The target is not just "remove `require_once`". The real target is:

- one clear bootstrap per entry root
- Composer autoload for classes
- explicit class usage instead of string-based loading
- views that only render data
- helpers moved out of views/scripts into classes or dedicated partials

## Current Root Chains

Main MVC app:

1. `index.php`
2. `app/config.php`
3. `app/App.php`
4. controller file
5. `app/Controller.php`
6. model/view/helper includes

Separate payment root:

1. `vnpay_php/*.php`
2. `app/config.php` and `vnpay_php/config.php`
3. manual includes for services/models/helpers

## Biggest Blockers

### 1. Dynamic string-based loading

Examples:

- `$this->model('UserModel')`
- `require_once "./models/{$model}.php";`
- `require_once './controllers/'.$this->controller.'.php';`

Why this is a blocker:

- IDE sees generic `object`, not `UserModel`
- missing methods are found late at runtime
- rename/refactor is fragile
- static analysis has weak or no type information

Required fix:

- move to Composer autoload
- replace string-based model loading with explicit classes like `new UserModel()`
- keep routing dynamic only at the controller lookup boundary, not in model/service usage

### 2. Views doing application work

Examples:

- `views/home.php` loads config and models, reads session, defines `render_footer()`
- `views/front/ProductDetailView.php` loads helpers, loads `RatingModel`, creates `Controller`
- `views/back/DiscountForm.php` calls `$this->model(...)`

Why this is a blocker:

- views become hidden dependency loaders
- debugging flow is unclear
- autoload alone does not solve this
- IDE cannot reliably trace ownership and data flow

Required fix:

- controllers/services prepare data first
- views receive only `$data` and render it
- helper functions move into helper classes or dedicated partials

## Target Architecture

### Bootstrapping

- `index.php` loads `vendor/autoload.php` and one app bootstrap file
- each `vnpay_php/*.php` entry file loads the same shared bootstrap plus VNPay-specific config

### Class loading

- start with Composer `classmap` for `app/`, `controllers/`, `models/`
- later, optionally move to PSR-4 namespaces

### Controllers

- instantiate concrete models/services directly
- stop using `$this->model('...')` for new code
- gradually remove dynamic model factory usage

### Views

- render only data already prepared by controller/service
- no model creation
- no controller creation
- no config include
- no app helper definition inside view files

### Helpers

- convert global helpers to classes, for example:
  - `Markdown::toHtml()`
  - `AdminUrlHelper::fallbackUrl(...)`
  - `VnpayLogger::log(...)`

## New Task Order

### Phase 1. Establish the loading foundation

1. Update `composer.json` to add Composer autoload for project classes.
   - Start with `classmap` for `app/`, `controllers/`, `models/`
   - This is the lowest-risk first step because current classes have no namespaces

2. Create one shared bootstrap file for the MVC app.
   - Move common startup behavior into a single bootstrap
   - `index.php` should stop manually loading multiple class files

3. Simplify `index.php`.
   - Load `vendor/autoload.php`
   - Load the shared bootstrap
   - Instantiate `App`

4. Refactor `app/config.php` so it behaves like bootstrap/config only.
   - Keep constants and startup logic
   - Stop requiring config from class files later in the migration

### Phase 2. Remove `require_once` from the root of the chain

5. Refactor `app/App.php`.
   - Remove controller file `require_once`
   - Replace raw filename loading with controller class resolution
   - Add explicit `class_exists` and `method_exists` checks

6. Refactor `app/Controller.php`.
   - Remove model file `require_once`
   - Remove view file `require_once` from the model loader path
   - Keep `view()` only as a renderer
   - Mark `model($model)` as transitional only

7. Convert base classes used across the project.
   - `app/DB.php`
   - `models/BaseModel.php`
   - `app/MailService.php`
   - `app/Markdown.php`

### Phase 3. Solve the first biggest blocker: dynamic string loading

8. Replace `$this->model('XxxModel')` in controllers with concrete classes.
   - Prefer `new XxxModel()`
   - Better: inject/store typed properties in controller constructor
   - Example target:
     - from `$userModel = $this->model('UserModel');`
     - to `$userModel = new UserModel();`

9. Reduce the dynamic loading boundary in `app/App.php` only to controller resolution.
   - Dynamic controller selection is acceptable at the router boundary
   - Dynamic model/service loading inside controllers is the part that hurts IDE support most

10. Audit all controllers and remove remaining string-based model loading.
   - Prioritize controllers used most often or with the most dependencies:
     - `controllers/Home.php`
     - `controllers/Auth.php`
     - `controllers/Order.php`
     - `controllers/Product.php`
     - `controllers/Discount.php`

### Phase 4. Solve the second biggest blocker: views doing application work

11. Refactor `views/home.php` first.
   - Remove direct `require_once`
   - Remove direct model creation
   - Stop reading app state that should come from controller/bootstrap-owned services
   - Move `render_footer()` into a dedicated partial or helper class

12. Refactor `views/admin.php`.
   - Remove inline helper ownership where possible
   - Keep it as a layout/shell only
   - Limit it to rendering the selected page and prepared admin layout data

13. Fix views that currently create models or controllers.
   - `views/front/ProductDetailView.php`
   - `views/back/DiscountForm.php`
   - any other view calling `$this->model(...)`, `new Model`, or `new Controller`

14. Move data gathering into controllers for those views.
   - Example:
     - product ratings, CSRF token, provider info, markdown conversion inputs should be prepared in `controllers/Home.php`
     - discount select options should be prepared in `controllers/Discount.php`

15. Convert helper-style global functions used inside views/scripts into classes or partials.
   - `render_footer`
   - `buildReturnUrl`
   - `markdown_to_html`
   - `vnpay_log`

### Phase 5. Convert the rest of the class graph

16. Convert all model files under `models/`.
   - Remove `require_once`
   - keep inheritance/relations working through autoload
   - clean model-to-model dependencies like `PurchaseOrderModel -> InventoryModel`

17. Convert all controllers under `controllers/`.
   - Remove `require_once "app/Controller.php"`
   - remove direct config and service includes
   - prefer direct class usage

18. Refactor controllers with duplicated low-level behavior into services/helpers.
   - Example: email sending in `controllers/Auth.php` should use `MailService`
   - avoid controller-local copies of mail/bootstrap logic

### Phase 6. Separate handling for VNPay entry scripts

19. Treat `vnpay_php/*.php` as a second bootstrap root.
   - do not mix this work into the main MVC bootstrap step blindly
   - each script should load shared bootstrap + VNPay-specific config cleanly

20. Refactor the heaviest VNPay entry files first.
   - `vnpay_php/vnpay_return.php`
   - then `vnpay_php/vnpay_ipn.php`
   - then query/refund/create-payment scripts

21. Move VNPay helper logic into dedicated helper/service classes.
   - logging
   - signature verification
   - payment response handling

### Phase 7. Verification and hardening

22. Run `composer dump-autoload` after each batch of loader changes.

23. Use IDE inspection/static analysis to find:
   - unknown classes
   - unknown methods
   - dead helper functions
   - views still creating dependencies directly

24. After the project is stable on Composer autoload + explicit classes, consider optional PSR-4 namespaces.
   - This is a cleanup phase, not the first phase
   - Doing it too early increases migration risk

## Recommended Execution Priority Inside the Codebase

If the migration is done incrementally, use this order:

1. `composer.json`
2. `index.php`
3. `app/config.php`
4. `app/App.php`
5. `app/Controller.php`
6. `app/DB.php`
7. `models/BaseModel.php`
8. `app/MailService.php`
9. `app/Markdown.php`
10. `controllers/Home.php`
11. `views/home.php`
12. `views/front/ProductDetailView.php`
13. `controllers/Discount.php`
14. `views/back/DiscountForm.php`
15. remaining controllers
16. remaining models
17. `views/admin.php` and remaining views
18. `vnpay_php/vnpay_return.php`
19. other `vnpay_php/*.php`

## Definition of Done

The migration is complete when:

- class files no longer depend on manual `require_once`
- `index.php` and VNPay entry files use a clear bootstrap path
- controllers use concrete classes instead of string-based model factories
- views no longer create models/controllers or include config/helpers directly
- helper functions used across files are moved into classes or dedicated partials
- IDE can resolve most classes and methods directly without following manual include chains
