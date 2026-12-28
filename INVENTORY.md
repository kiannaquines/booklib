# Book and equipment inventory

## Librarian workflow

- Create or edit a book or equipment item to set its physical **Total Quantity**, title/name and photo. A quantity of zero is valid.
- The admin tables display total, available, reserved and borrowed quantities. Available quantity is calculated as total minus active reservations, never below zero.
- A pending reservation holds one item. Approving it changes the allocation from reserved to borrowed; it does not consume another item. Rejecting or cancelling a pending reservation releases its allocation.
- When an approved item is physically returned, edit its reservation and choose **Returned**. An overdue reservation continues to hold stock until it is resolved by a librarian. Approved reservations cannot be deleted without first resolving the loan.
- A manually unavailable item cannot accept new allocations, even if it has stock. An item's total cannot be lowered below its active allocations, and deleting items with active reservations is blocked.
- Students see titles, photos and availability messages, not physical quantity or per-item slot counts. Personal daily reservation limits and per-item daily slot limits still apply separately. A cancelled reservation releases physical quantity, not the daily slot it already used.

## Deploying an existing database

1. Back up the database, then run `php artisan migrate` and `npm run build`. Run `php artisan storage:link` if the public storage link does not exist.
2. Review existing book/equipment totals, pending and approved reservations, and unavailable items. Historical records may include already-returned items still marked approved, or items automatically marked unavailable by the old logic. The migration preserves these records rather than guessing their real-world status. Reconcile them with the librarian before relying on the resulting counts.
3. The old `available_quantity` database column is retained for compatibility, but the current application no longer uses it as a stock counter. Reservation records are the source of truth for allocations.
4. Rollback of the return-status migration maps `Returned` back to `Rejected`, because the old schema cannot represent returns.

No new physical inventory counts or item photos have been assumed. Existing photos are retained, and items without an image display a fallback icon until a photo is uploaded.
