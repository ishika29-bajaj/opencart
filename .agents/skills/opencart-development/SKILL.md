---
name: opencart-development
description: Implement and debug features in this OpenCart repository across admin and storefront PHP, Twig, language, and database code.
metadata:
  short-description: Develop features in this OpenCart project
---

# OpenCart Development

Use this skill for feature work and bug fixes in this repository. The checked-in application reports OpenCart version `4.1.0.4` in `index.php`; verify the current code before relying on version-specific behavior.

## Trace the existing flow

- Start from the route or visible behavior and follow the relevant controller, model, language file, and Twig template. Check shared controllers, events, extension code, and schema definitions when the flow crosses them.
- Keep admin and catalog implementations in their respective `admin/` and `catalog/` trees. Shared engine and helpers are under `system/`.
- Before adding a parallel implementation, look for an existing OpenCart model method, event, extension point, or neighboring feature that already owns the behavior.
- Match nearby PHP namespaces, route names, loader calls, data keys, response handling, and formatting. Avoid unrelated cleanup while fixing a focused issue.

## Admin and storefront behavior

- For admin changes, trace list/form/save flows together. Preserve the existing permission checks for each operation, form validation and language error messages, and `user_token` handling in generated links and forms.
- For storefront changes, trace request data through session/customer state and the response or redirect. Preserve language-aware routes and use the established language-file and Twig data patterns.
- Treat request values as untrusted. Follow nearby validation and casting conventions, escape values used in SQL with the database API, and rely on Twig's established output escaping rather than adding raw output casually.

## Data and persistence

- Inspect existing model methods and schema/install definitions before changing persistence. Use `DB_PREFIX` and the database conventions in nearby models.
- If a change needs a table or column, identify the repository's supported schema or upgrade path and keep installation/upgrade behavior consistent. Do not introduce request-time schema changes as a shortcut.

## Verify the change

- Check the changed flow end to end, including relevant admin/storefront routes, validation or permission failures, and rendered template data where applicable.
- Discover and run the narrowest existing checks that cover the change. If no applicable automated check exists, use an appropriate static or manual check and state what was verified and what was not.
- Keep the patch limited to the requested behavior and report any assumptions that could not be confirmed from the repository.
