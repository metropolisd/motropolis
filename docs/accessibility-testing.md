# Accessibility testing: grid and function data

Covers SIM.1.3: the grid ("Stadsgebied"), the function list ("Mogelijke functies in gebied") and the
impact panel ("Gevolgen voor leefkwaliteit").

## Automated checks

```bash
npx playwright install chromium   # once
npm run test:a11y
```

This builds the assets, starts the app on port 8010 (change it with `A11Y_PORT`) and runs `tests/a11y` in
Chromium. If the page loads without styling or script, delete a leftover `public/hot` from a stopped `npm run dev`.

| File | Checks |
| --- | --- |
| `keyboard.spec.js` | Keyboard-only use, focus order, no keyboard traps, visible focus |
| `labels.spec.js` | Roles, accessible names, descriptions and states |
| `announcements.spec.js` | Text sent to the live regions when selecting, assigning, previewing and failing |
| `axe.spec.js` | WCAG 2.2 A/AA rules, including contrast, in every state of the page |

These checks prove that the right information is exposed. They do not prove that a screen reader speaks it
at the right moment or that it is pleasant to listen to. That is what the manual check is for.

## Manual check

Do this before a release and after changes to these three parts. Use at least one combination:

- Windows: NVDA with Chrome or Firefox
- macOS: VoiceOver (Cmd+F5) with Safari. First turn on Safari > Settings > Advanced > "Press Tab to highlight
  each item on a webpage".

Put the mouse away and reload the page before you start. In NVDA, arrow keys read the page in browse mode.
Press NVDA+Space for focus mode when they should move through the function list.

The exact wording around names and states differs per screen reader. The quoted Dutch text should be there.

### Screen reader and keyboard

| # | Do | Expect | Pass/fail |
| --- | --- | --- | --- |
| 1 | List the headings and regions | All three parts are listed by name | |
| 2 | Tab to the grid | Grid "Stadsgebied", its instructions and "Rij 1, Kolom 1: Leeg", not pressed | |
| 3 | Move with the arrow keys | Each area is read once, with its position and content | |
| 4 | Go to row 1, column 1 and press Enter | The area is pressed. "2 functies beschikbaar (Wonen, Parken)" is spoken in full | |
| 5 | Tab to the function list | The list name, the selected area and the instructions are read | |
| 6 | Press Down arrow | "Functie 1 van 2: Wonen", its description and what Enter does. A short preview result follows without cutting this off | |
| 7 | Press Enter | "Wonen toegewezen", the change of +2 and the new city score 52. The function is now pressed | |
| 8 | Press Down, Right, Enter | Focus moves to the impact panel. The result is introduced as "Voorbeeld" | |
| 9 | Read through the impact panel | Benefits and drawbacks are read as lists under their headings | |
| 10 | Press Escape | Focus is back on the "Voorbeeld" button of Parken. The score is still 52 | |
| 11 | Press Escape again | "Selectie opgeheven". Focus is on "Rij 1, Kolom 1: Wonen" | |
| 12 | Select row 1, column 4 | "geen functies" is spoken. Tab skips the empty list | |
| 13 | Select row 1, column 1, stop the server and activate Parken | The error is spoken at once. Focus stays on Parken and the area keeps Wonen | |

### Visual

| # | Do | Expect | Pass/fail |
| --- | --- | --- | --- |
| 14 | Tab through the page | You can always see where focus is, also on coloured areas | |
| 15 | Zoom to 400% and repeat steps 4 to 10 | Everything is usable. Only the grid itself scrolls sideways | |
| 16 | Turn on high contrast (Windows contrast themes) | Focus and the selected area are still visible | |

### Result

| Date | Tester | Screen reader, browser and versions | Failed steps | Ticket |
| --- | --- | --- | --- | --- |
| | | | | |
