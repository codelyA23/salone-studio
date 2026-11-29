# Project 2 documents

- **Project 2 Report.pdf:** five A4 pages with the group roster, linked contents, requirements, implementation, evaluation, Harvard references and source/live QR codes.
- **Project 2 A3 Display.pdf:** four landscape A3 sheets with the nine required interface views, an additional mentorship view, design references, architecture, database relationships, navigation and the booking workflow.
- **Verification.md:** the local and hosted checks completed on 29 November 2026.

The interface screenshots in `screenshots/project2` were captured from an isolated local demonstration installation using sample accounts, events and participation records. They are not claims about real workshop attendance or user research. The separately verified live installation starts with the resource library; its members create their own accounts. Administrator credentials are not published in the repository.

## Rebuild the PDFs on Windows

Install Python packages `reportlab` and `Pillow`. The builder uses the installed Windows Tahoma font files in `C:/Windows/Fonts`.

```powershell
python docs/build_project2.py --live-url 'https://salone-studio.vercel.app/'
```

Render both outputs and inspect their pages after changing the content. The builder checks that the five report pages do not overflow. Print the report at A4 and the display at A3 landscape, using actual size or 100% scaling.
