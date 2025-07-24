# Aditya D11 Project

This is a Drupal 11 project cloned from the IIST project and customized for the Aditya domain.

## Project Setup

This project has been cloned from the IIST D11 project and the following changes have been made:

### Theme Changes
- Renamed theme from `iist_bootstrap` to `aditya_bootstrap`
- Updated all theme function names and references
- Updated theme info file with new name and description

### Configuration Changes
- Updated Lando configuration for local development
- Updated composer.json project references
- Database credentials updated for Aditya project

### Development Environment

To set up the local development environment:

1. Install Lando if not already installed
2. Run `lando start` to start the development environment
3. Import your database
4. Install Drupal dependencies with `lando composer install`
5. Access the site at the provided Lando URL

### Database Setup

The project is configured to use:
- Database name: `aditya_webdevu11`
- Database user: `aditya_webdevu11`
- Database password: `aditya_webdevp11`

### Theme Development

The custom theme is located at:
`web/themes/custom/aditya_bootstrap/`

This theme includes:
- Bootstrap Barrio as base theme
- Custom SCSS compilation
- TB Megamenu integration
- Icon support in menus
- Responsive design

## Next Steps

1. Update site name and branding in Drupal admin
2. Customize theme colors and styling as needed
3. Update content and menu structure for Aditya domain
4. Configure domain-specific settings
5. Set up production hosting environment

## Git Repository

This is a fresh git repository. To push to a new remote:

```bash
git add .
git commit -m "Initial commit for Aditya D11 project"
git remote add origin YOUR_REPOSITORY_URL
git push -u origin master
```
