# I Recommend This Plugin

"I Recommend This" is a WordPress plugin that allows users to recommend/like posts with a simple click. It provides a modern, lightweight alternative to comment-based engagement by letting visitors show appreciation for content.

## Features

- Simple recommendation/like system for WordPress posts and pages
- Customizable like button with thumb or heart icons
- Counter display showing the number of recommendations
- Widget to showcase most recommended posts
- Shortcodes for displaying recommendation buttons and top posts
- Gutenberg block integration
- GDPR compliance with IP anonymization
- Extensive developer hooks and filters

## Documentation

For detailed information, see the following documentation:

- [Overview](docs/overview.md) - Plugin architecture, file structure, and process flow
- [Developers Guide](docs/developers.md) - Hooks, filters, and integration methods
- [Advanced Usage](docs/advanced-usage.md) - GDPR, caching, and customization examples
- [Technical Reference](docs/technical-reference.md) - Functions, classes, and methods reference


## Development Setup

1. Clone the repository:

   ```sh
   git clone https://github.com/webtions/i-recommend-this.git
   ```

2. Navigate to the plugin directory:

   ```sh
   cd i-recommend-this
   ```

3. Use the Node version from `.nvmrc` (20.10.0):

   ```sh
   nvm use
   ```

4. Install dependencies:

   ```sh
   npm install
   composer install
   ```

## Development Commands

- Build the block:

  ```sh
  npm run build
  ```

- Watch for changes and rebuild the block automatically:

  ```sh
  npm run start
  ```

`npm run build` only builds the Gutenberg block. It compiles `blocks/recommend/src/` into `blocks/recommend/build/` and copies `block.json` across. The CSS in `assets/css/` and the JS in `assets/js/` are written by hand and are not built.

- PHP checks (Composer scripts):

  ```sh
  composer lint            # PHP syntax check (parallel-lint)
  composer standards:check # WordPress coding standards (phpcs)
  composer standards:fix   # Auto-fix coding standard issues (phpcbf)
  composer analyze         # Static analysis (phpstan)
  ```

## Running Tests

- JavaScript tests (Jest, in `assets/js/test/`):
  ```sh
  npm run test:unit
  ```
- PHP tests (PHPUnit with the WordPress test suite, in `tests/php/`). Install the test suite once into an empty database, then run the tests:
  ```sh
  bin/install-wp-tests.sh <db-name> <db-user> <db-pass> [db-host] [wp-version]
  composer test
  ```

Both suites run on every pull request in GitHub Actions.

## Requirements

- WordPress 6.1 or higher
- PHP 8.2 or higher

## License

This project is licensed under the GPL-3.0 License - see the [GNU General Public License](http://www.gnu.org/licenses/gpl-3.0.txt) for details.

## Security

Please report security bugs found in the source code through the [Patchstack Vulnerability Disclosure Program](https://patchstack.com/database/vdp/i-recommend-this). The Patchstack team will assist you with verification, CVE assignment, and notify the developers of this plugin.
