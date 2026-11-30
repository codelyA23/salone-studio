# Project 2 documents

## Submission body

**Project 2 A3 Portfolio.pdf** is the current submission body: five landscape A3 pages covering all six sections required by the brief. It begins with substantive content and has no cover page. Print at A3 landscape, actual size or 100% scaling. The student will add any cover separately.

| Brief section | Portfolio evidence |
|---|---|
| 1. Organisation | Page 1: identity, background, mission, services and target users |
| 2. Problem and research | Page 1: brief/source review, user needs, proposed response and evaluation limits |
| 3. UI/UX | Page 2: mood board, palette, typography, design rules and three reconstructed wireframes |
| 4. Interface design | Pages 1–4: all nine required screens and an additional mentorship view |
| 5. System | Page 5: architecture, code arrangement, database keys/relationships, navigation and workflows |
| 6. Final product | Pages 1–5: implemented screenshots; page 5: live/source links and both QR codes |

Page 5 also records verification and Harvard references. All authored text uses Tahoma 12, black headings and right-aligned page numbers. The roster includes Alie Timothy Kallon, ID **905004621**.

## Supporting documents

- **Project 2 Report.pdf:** five A4 pages for reading; supplementary to the complete A3 portfolio, with no cover page.
- **Project 2 A3 Display.pdf:** four supplementary poster sheets with larger screenshots and diagrams; these do not replace the five-page submission body.
- **Salone Studio System Overview.pdf:** six A4 pages explaining the system, proposed presentation order, demonstration, assigned checks and evidence plan.
- **Salone Studio Technical Guide.pdf:** detailed code learning guide. Use the current source and Verification.md for the later hosted deployment and checks.
- **Group Responsibilities and Rehearsal.md:** editable speaking allocation and contribution/rehearsal log. Implementation is confirmed by Mohamed; other review and testing tasks remain planned until the named member performs and records them.
- **Verification.md:** the 29 November checks and seven distinct rehearsal-preparation checks completed on 30 November 2026.

PowerPoint work is deferred at the student's request. Any saved deck is a working copy and is not part of this document sign-off.

The screenshots in screenshots/project2 come from an isolated demonstration installation using sample accounts, events and participation records. They are not evidence of real workshop attendance or user research. The live site also has labelled rehearsal examples. Private learner/administrator access details are stored outside the public project; do not add them to the repository or presentation.

## Remaining human preparation

Each presenter must rehearse their assigned actions and record the work they actually complete. The proposed 15-minute order is a preparation plan, not a timing requirement from the brief. Actual individual contribution evidence and the student's separate cover remain to be supplied. The documents do not claim that the group has already rehearsed or that planned reviews have been completed.

Earlier Assignment 1 documents are retained as historical material, not the current Project 2 submission. The original individual project is unchanged.

## Rebuild the PDFs on Windows

Install Python packages reportlab and Pillow. The builders use Windows Tahoma files in C:/Windows/Fonts and the supplied screenshots.

~~~powershell
python docs/build_project2.py --live-url 'https://salone-studio.vercel.app/'
python docs/build_portfolio.py
python docs/build_rehearsal.py
~~~

Render and inspect every changed page after rebuilding. The builders check content overflow; rendered visual checks are still required.

