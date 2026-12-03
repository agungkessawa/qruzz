# QRuzz implementation brief for AI-assisted development

Use [QRuzz-PRD.md](QRuzz-PRD.md) for product behavior and [AGENTS.md](AGENTS.md) for repository conventions. The PRD records the instructor's decisions on joining, exports, and gameplay. Use the logo concept as a visual reference for the original QRuzz identity.

## Architecture and skills

- Build inside this workspace as one Laravel monolith with Blade, jQuery, Tailwind, Vite-built static assets, and MySQL on shared hosting. Browser updates use short AJAX requests. Deployment should work with ordinary PHP requests and compiled assets. Keep the live game independent of persistent workers, WebSockets, or a separate frontend deployment.
- Apply the existing `laravel-best-practices` skill for backend work, `tailwindcss-development` for UI work, and `testing-best-practices` for test design and reviews. Read applicable repository rules first. Check installed versions and use Laravel Boost documentation tools when available. These existing skills cover the build. Keep QRuzz-specific decisions in the PRD and this brief.
- Confirm the working PHP version, extensions, database access, writable paths, and public document root for the production dependency set on ICON. Check the lockfile and hosting platform before choosing compatible XLSX and QR tooling. Obtain approval before changing project dependencies, including any additions for jQuery, XLSX import/export, or server-generated QR codes.
- Use fictional quiz questions and generated roster fixtures for automated tests. Keep source workbooks, student names and NIMs, and credentials out of source control and public files. Logs should identify failures without including roster contents or join credentials.

## Suggested build order

1. **Staff and rosters.** Set up staff authentication and authorization, then deliver manual class, student, and enrollment management with archiving and restoration. Add workbook import preview and confirmation against the same records. Use database uniqueness for the class external ID, NIM, and enrollment pair. Demonstrate repeated import, matching manually created records, and cross-class enrollment using synthetic workbooks with the observed structure.
2. **Quiz authoring.** Build the template list and editor with four choices, one correct answer, configurable time, and optional image. Validate image content and size, and preserve the question and image versions used by each game.
3. **One playable question.** Build separate host, player, and read-only projector screens. Complete class selection, join link and QR, NIM-only entry for eligible students, lobby, synchronized start, answer submission, close, and reveal before building the full round. Use short polling with small state payloads, a server time reference, and a separate operation for each host action.
4. **Full round and scoring.** Add progression, result history, both score calculations, and reconnect behavior. Keep the server authoritative. Enforce seating, one participant per student, and one answer per question under concurrent requests. Ensure duplicated submissions recover the original outcome and that manual closure and answer acceptance have a consistent ordering. Use the fastest light polling needed for the start transition and use slower polling while waiting.
5. **Exports and rehearsal.** Build staff-only class and game views and XLSX downloads with the grade-template class header, one row per student, and one pure and speed score column pair for each selected game. Match results by student and run IDs, and verify repeated titles and blank-versus-zero behavior. Review the student layout on mobile, test the projector from typical viewing distance, and rehearse 35 players on staging with realistic answer bursts.

## Release checks

- Verify the exact transition rules in the PRD. Refresh the host, player, and projector in each main phase and check that they recover the same game state. Check that a closed question cannot be reopened accidentally and that retrying a host action does not advance twice.
- Review the player, projector, and staff response fields independently. Keep correct answers out of all student and projector responses until the reveal, and keep pure scores and NIMs out of public game views.
- Verify roster preview and import against the provided structure, including numeric and text NIMs, duplicate rows, same NIM across classes, the duplicated section letter, and unsupported workbook layouts. Rehearse only with synthetic data until staff are ready to upload their actual rosters.
- Run the relevant Laravel/Pest tests, the frontend production build, and the repository formatting checks. Record the hosting rehearsal result separately from local test results, including any request errors, timer divergence, or PHP resource limits observed on ICON.

## Logo concept

[QRuzz logo concept](QRuzz-logo-concept.png) was generated with the built-in ImageGen tool as a transparent PNG. The visual direction draws on the warm red and orange, navy, and angular geometry of the [INSTIKI brand guide](https://instiki.ac.id/wp-content/uploads/2022/04/220307_INSTIKI_Brand-Guideline_Revisi-2.pdf#page=9).

> Use case: logo-brand. Asset: original QRuzz classroom quiz web app logo concept, transparent PNG. Create one clean horizontal lockup with a compact angular Q symbol suggesting a quick answer/checkmark and a bold navy wordmark exactly “QRuzz”. Draw inspiration from INSTIKI Bali’s geometric visual language and warm red/orange with deep navy palette. Invent a distinct Q silhouette, avoid the campus bird/paper-plane shape, institutional seal, other wording, or readable QR patterns. Flat solid colors, crisp vector-like contours, strong silhouette and legibility on a phone. Center the complete lockup with modest even margins, genuine transparent background, no gradients, mockup, shadows, watermark or texture.
