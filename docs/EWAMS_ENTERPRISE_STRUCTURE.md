# EWAMS Enterprise Structure

EWAMS uses one configurable approval engine across administrative, payment,
procurement, stores, and finance processes. The canonical runtime definition is
stored in `config/ewams.php`.

## Modules

1. Non-Payment Administrative Workflow
2. Administrative Payments Workflow
3. Procurement Workflow
4. Stores & Inventory Management
5. Finance & Payment Processing

Memo types are mapped to a module by `WorkflowService::moduleForMemo()`.
Unrecognised memo types retain compatibility with the existing `path_type`
values.

## Workflow Behaviour

- The requesting officer submission is recorded as the completed first stage.
- The first approving role is marked `Pending`.
- Future stages are stored as `Waiting`.
- Approval activates the next stage and sends a notification to the responsible
  substantive or acting officer.
- The module completion label is applied only after its last stage.
- Existing workflows that contain only the current pending action are expanded
  from the configured template when the action is approved.

Every approval, return, resubmission, delegation, and acting assignment remains
recorded in the existing audit tables.
