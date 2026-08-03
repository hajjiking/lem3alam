# Debug Session: tasker-tasks-crash
- **Status**: [OPEN]
- **Issue**: Tasker opening the Tasks tab can trigger a Flutter red screen with `'package:flutter/src/widgets/framework.dart': Failed assertion: line 6161 pos 14: '_dependents.isEmpty': is not true.`
- **Debug Server**: http://127.0.0.1:7778/event (ADB reverse)
- **Log File**: .dbg/trae-debug-log-tasker-tasks-crash.ndjson

## Reproduction Steps
1. Launch the Flutter app.
2. Sign in as a tasker account.
3. Open the Tasks tab.
4. Observe whether the red screen appears during task loading or immediately after auth/task state changes.

## Hypotheses & Verification
| ID | Hypothesis | Likelihood | Effort | Evidence |
|----|------------|------------|--------|----------|
| A | Auth state flips to unauthenticated during task loading, causing router redirect teardown while Tasks widgets still depend on providers. | High | Low | Pending |
| B | A task request still maps a non-401 API error to session expiry and forces a logout from inside repository code. | High | Low | Pending |
| C | `TaskListScreen` or a child provider performs a provider read/write during widget disposal after scroll/list refresh activity. | Medium | Medium | Pending |
| D | `GoRouter` refresh from `RouterNotifier` still occurs in the same visual transition window as shell/tab disposal. | Medium | Medium | Pending |
| E | Another task-related provider outside the main screen path is auto-disposing or invalidating inherited dependencies during the tab switch/load cycle. | Medium | Medium | Pending |

## Instrumentation
- [auth_controller.dart](file:///C:/xampp/htdocs/m3alam/flutter_app/lib/src/features/auth/presentation/auth_controller.dart): bootstrap failure + `expireSession()` entry
- [tasks_repository_impl.dart](file:///C:/xampp/htdocs/m3alam/flutter_app/lib/src/features/tasks/data/tasks_repository_impl.dart): task list entry + API error recovery
- [app_router.dart](file:///C:/xampp/htdocs/m3alam/flutter_app/lib/src/routing/app_router.dart): redirect evaluation with auth/splash state

## Log Evidence
Pre-fix log file initialized and cleared: `.dbg/trae-debug-log-tasker-tasks-crash.ndjson`

## Verification Conclusion
Pending runtime evidence.
