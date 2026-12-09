# Digitalku Core

The shared foundation for Digitalku applications (Laravel 13, PHP 8.4+).

> This repo is a read-only copy produced by an automatic split from the monorepo.
> Send issues and pull requests to the main monorepo.

## Using core in an app

1. `composer require digitalku-apps/core`, then add the traits `HasAccess` and `HasTwoFactor` to the `User` model.
2. Assets: `resources/css/app.css`

   ```css
   @import 'tailwindcss';
   @import '../../vendor/digitalku-apps/core/resources/css/dk.css';
   ```

   `resources/js/app.js`: `import '../../vendor/digitalku-apps/core/resources/js/dk.js';`
3. Install core's JS dependencies in the app (loaded separately, only when used):

   ```bash
   npm i @tiptap/core @tiptap/pm @tiptap/starter-kit @tiptap/extension-text-align \
         @tiptap/extension-image @tiptap/extension-table @tiptap/extension-youtube chart.js
   ```

4. `vite.config.js`: `resolve: { preserveSymlinks: true }` so those dependencies are found from the app's `node_modules`.

## License
AGPL-3.0-only. See `LICENSE`.
