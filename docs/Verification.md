# Verification record

Date: 29 November 2026.

The isolated Apache/MariaDB installation passed 50 HTTP smoke checks and eight database session checks. The TiDB Cloud installation separately passed all eight session-storage checks over verified TLS.

The deployed application at https://salone-studio.vercel.app/ passed the following 32 workflow checks. Accounts and feature records created by the live verification were disposable and removed afterward.

PASS Public homepage responds over HTTPS
PASS Hosted session cookie is Secure, HttpOnly and SameSite
PASS Anonymous dashboard access is redirected
PASS Private configuration remains inaccessible
PASS Registration stores a disposable test account
PASS Registered account can sign in
PASS Login rotates the hosted session identifier
PASS Registration stores a disposable test account
PASS Registered account can sign in
PASS Login rotates the hosted session identifier
PASS Dashboard restores identity from the shared database session
PASS Ordinary members cannot access administration
PASS Lesson completion is saved on TiDB
PASS Dashboard displays persisted learning progress
PASS Member profile edits persist
PASS Saved profile is rendered on the next request
PASS Resource search reads the imported library
PASS Workshop booking commits successfully
PASS A full workshop rejects an additional booking
PASS Capacity remains at one registered member
PASS Cancellation updates the hosted booking
PASS A discussion is created with its saved identifier
PASS Another member can reply to the hosted discussion
PASS The reply is visible on a subsequent request
PASS A learner can request an approved mentor
PASS Mentor email is hidden before acceptance
PASS The mentor can accept with email-sharing agreement
PASS Accepted mentorship exposes the agreed contact details
PASS Administrator reports load on the managed database
PASS Engagement report exports as CSV
PASS Logout destroys the hosted member session
PASS Logged-out sessions cannot reopen the dashboard

32 live workflow checks passed.

These checks establish observed behaviour for the tested workflows. They are not user-study results, a load test, or a claim of full accessibility compliance.

## Rehearsal preparation — 30 November 2026

The approved presentation administrator and a separate ordinary learner were used to prepare explicitly labelled demonstration records on the hosted application. A future workshop has a learner reservation; a separate started workshop has sample attendance. A discussion has a reply, and a learner-to-mentor request remains pending for the demonstration.

The following seven preparation checks passed:

- Learner progress is saved.
- The future workshop reservation appears.
- The started workshop has recorded sample attendance.
- The discussion reply appears.
- The mentorship request remains pending.
- The administrator report loads.
- The engagement CSV exports.

These are preparation checks, separate from the 29 November workflow suite. They do not establish that each group member rehearsed or completed their allocated review. Credentials are stored only in private local access files outside this repository. The demonstration records are sample data, not real event participation.
