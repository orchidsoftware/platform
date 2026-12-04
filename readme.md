<p align="center"> 
 <a href="https://orchid.software/"><img src="https://raw.githubusercontent.com/orchidsoftware/.github/e23597cffa8cbf24d47913ce903fcc7aa4a59335/web/avatars/orchid-github-splash.svg" alt="Laravel Orchid"></a>
</p>

<h4 align="center">For the full documentation, visit <a href="http://orchid.software">orchid.software</a>.</h4>

Orchid is a free [Laravel](https://laravel.com) package that abstracts standard business logic and allows code-driven rapid application development of back-office applications, admin panels, user panels, and dashboards.

<p align="center">
<a href="https://github.com/orchidsoftware/platform/actions"><img src="https://github.com/orchidsoftware/platform/actions/workflows/phpunit.yml/badge.svg"></a>
<a href="https://github.com/orchidsoftware/platform/actions/workflows/coverage.yml"><img src="https://raw.githubusercontent.com/orchidsoftware/platform/refs/heads/master/.github/badges/coverage.svg" /></a>
<a href="https://packagist.org/packages/orchid/platform"><img alt="Packagist" src="https://img.shields.io/packagist/dt/orchid/platform.svg"></a>
<a href="https://opencollective.com/orchid"><img src="https://img.shields.io/opencollective/all/orchid" alt="Open Collective backers and sponsors"></a>
</p>

### Interesting Features

- **Rapid Application Development** - Focus on PHP development and don't lose time with HTML, CSS, or JavaScript. Build application logic, not admin panels. Try the [quick start guide](https://orchid.software/en/docs/quickstart/) and kick-start the application's development.

- **Form Builder** - Prevent reinventing the wheel or forms. Orchid already supports many [form elements](https://orchid.software/en/docs/field/) "out of the box" and allows building all kinds of forms quickly.

- **Fast Loading Times** - Enjoy an SPA like performance! Transitions can be made without reloading a page and require no additional code. Thanks to the [Hotwire](https://hotwire.dev/) project, Orchid makes this a satisfying experience for both users and developers.

- **Access Permissions & Roles** - Take advantage of [access permissions](https://orchid.software/en/docs/access/), based on a user’s identity and corresponding role membership.

- **Filtering & Sorting** - Offer users the ability to filter and sort data quickly! Orchid uses an [Eloquent based filtering/sorting approach](https://orchid.software/en/docs/quickstart-sort-filter-table/).

- **Fast Full-Text Search** - Take advantage of the integrated [Laravel Scout based full-text search](https://orchid.software/en/docs/global-search/), which allows searching through all available content and displaying search results almost instantly.

- **Multiple Notifications Types** - Orchid offers [various types of notifications](https://orchid.software/en/docs/alert/) and allows the application to keep users informed appropriately.

<!--
https://github.com/orgs/orchidsoftware/discussions/2649
### Live Demo

<a href="https://demo.orchid.software/login">
  <img src="https://raw.githubusercontent.com/orchidsoftware/platform/master/.github/IMAGES/promo-full.png" alt="Laravel Orchid Platform" align="center" />
</a>

Curious but not (yet) in the mood to read the documentation? Click [here](https://demo.orchid.software/login), to experience a live demo of Orchid.

-->

<!--
## Getting started

### Documentation

* 🌍 [Documentation & Quick Start Guide](https://orchid.software/en/docs)
* 🇷🇺 Чтобы ознакомиться с руководством, посетите сайт [orchid.software](https://orchid.software/ru/docs)


### Blog

Orchid's [blog](https://blog.orchid.software/) informs about news and announcements around Laravel Orchid, including related projects.
-->

## Installing in Laravel

Before running `php artisan orchid:install`, update the user model for Orchid's authentication guard to extend `Orchid\Platform\Models\User`. If your model overrides `casts()`, merge `parent::casts()` into its return value. The installer publishes the screens with your configured Orchid user model and runs the migrations. If you change models after installation, update the imports in your published screens.

## Community

Continually striving to actively include feedback from the community in the development of Orchid greatly benefits its progress.
Support from the community is invaluable when providing well-structured and detailed feedback.

### GitHub

Create [issues](https://github.com/orchidsoftware/platform/issues) to report problems or participate in [discussions](https://github.com/orchidsoftware/platform/discussions) to ask questions, share ideas, and give opinions.

### Telegram User Groups

Join the [Global Community](https://t.me/orchid_community), [Russian Community](https://t.me/orchid_russian_community), or [Spanish Community](https://t.me/esLaravelOrchid) on Telegram.

### Discord

Join the [Discord](https://discord.gg/NxXhSHa5tq) server to chat with other Orchid users and the development team.

## Support Orchid

Thanks to the support of backers 🙏, Orchid is now available for both private and commercial purposes, free of charge. 🎉
Voluntary donations enable the team to allocate more time towards improving Orchid for the benefit of all users! 👍

<a href="https://opencollective.com/orchid#backers" target="_blank"><img src="https://opencollective.com/orchid/sponsors.svg?width=838"></a>
<a href="https://opencollective.com/orchid#backers" target="_blank"><img src="https://opencollective.com/orchid/backers.svg?width=838"></a>

## License

The MIT license covers Orchid. Check [the license](LICENSE) for further information.
