# Offer release checkpoint
One-time operational prerequisite to PR #60. The workflow uses the existing pinned SFTP account and production environment, with the existing shared deployment concurrency group. It does not install or change the application and never restores into the active store.

It copies the existing internal offer state (if present) and hash-named customer-link snapshots to a new protected directory under the existing private storage, verifies byte equality, checks the source a second time to detect concurrent edits, and rehearses a restore in an isolated directory that is then removed. No customer data is printed, uploaded as artifacts, or committed. Data is transiently read into runner memory. Avoid customer-offer edits during the checkpoint and subsequent release; this is not a transactional snapshot.

This is a same-host rollback copy, not an offsite disaster-recovery backup. Keep the checkpoint only until the release is accepted or rolled back, then delete that specific checkpoint from private storage; do not delete active customer records. Review/clear the temporary backup within seven days even if release is delayed. The workflow does not implement scheduled backup deletion. Do not run it repeatedly without reason.

A successful run is required before merging PR #60. After merge, verify the real authenticated offer lifecycle with synthetic data and the scheduled expiry cleanup separately.
