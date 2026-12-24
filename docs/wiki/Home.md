Aether Frontend Users is a Statamic add-on for member accounts on a public site: sign-in, sign-out and password reset, member roles that stay out of the Control Panel, and content that requires an account. It is for the developers who run a UAMS Statamic site and the editors who manage its members.

At v0.1.0 the add-on holds its service provider and its settings: the public address of each account page, which every later feature reads from one place. Sign-in, registration, password reset and member roles arrive in later releases, tracked in [the repository's issues](https://github.com/UAMS-Web/aether-frontend-users/issues). Single sign-on is not part of this add-on; `uams-web/aether-sso` owns it.

This wiki holds the documentation: a walkthrough, a task guide, the reference and troubleshooting. The [README](https://github.com/UAMS-Web/aether-frontend-users#readme) keeps an overview, the requirements and installation.

## Getting started

- [Installation (README)](https://github.com/UAMS-Web/aether-frontend-users#installation): add the package to a Statamic install.
- [Walkthrough](Walkthrough.md): install the add-on, publish its settings and change an account page address.

## Guides

- [Task guide](Task-guide.md): move the account pages to new addresses.

## Troubleshooting

- [Troubleshooting](Troubleshooting.md): one entry per symptom, with its cause and fix.

## Reference

- [Reference](Reference.md): every setting in `config/aether-frontend-users.php`.

## Project

- [Project](Project.md): where the add-on is developed and how to report a problem.
