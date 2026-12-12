# Page guides

Each Markdown file is the user-facing guide for one page or related pair of pages.

- Map named GET routes to guide filenames (without .md) in config/page-guides.php.
- PageGuide resolves the current route on the server. Nothing in a URL can select a file path.
- Keep each guide focused on what the page does, who can use it, and numbered instructions using the actual button labels.
- Document empty states, permissions, and reporting limitations where useful.
- Update the guide whenever a workflow or button changes. Add a route mapping and a guide when adding a page.
- Use plain Markdown headings, paragraphs, and lists. Raw HTML is stripped and unsafe links are disabled.
- Do not include credentials, private member details, or developer implementation instructions.
- general.md is the fallback for unmapped pages. Known application pages should have specific guides.
- Changes to Markdown take effect without a Vite build. Deploy the resources/guides directory along with the code.
