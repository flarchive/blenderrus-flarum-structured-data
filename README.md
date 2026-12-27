# Structured Data for Flarum

Add Schema.org JSON-LD to the HTML that Flarum serves to guests. The extension uses the public API document already prepared for the page. It makes no external requests and adds no database tables.

| Page | Output |
| --- | --- |
| Discussion | DiscussionForumPosting with its author, publication date, full rendered text, images and reply count |
| Reply | Comment under the original post, in page order, with a permalink |
| Discussion index | ItemList of titles and links |
| Public user profile | ProfilePage with a Person as its main entity |

Requires PHP 8.3 or later with DOM and Flarum 2.1 or later in the 2.x series. The page selection logic uses Flarum 2.1's pagePostIds metadata.

## Installation

Install the [Packagist package](https://packagist.org/packages/blenderrus/flarum-structured-data) from your Flarum root directory.

    composer require blenderrus/flarum-structured-data:^1.0
    php flarum extension:enable blenderrus-structured-data
    php flarum cache:clear

The admin panel is available in English, German and Russian. To report a problem, [open an issue on GitHub](https://github.com/BlenderRUS/flarum-structured-data/issues) with your Flarum and PHP versions and an example of the expected output.

## Configure

Open **Administration → Structured Data**. Discussions, lists and profiles are enabled by default. Turn off overlapping types if another extension emits the same markup.

Enter comma-separated usernames to skip editorial accounts or bots. Matching ignores case. An excluded author removes their discussions from markup, including list entries. An excluded reply author removes just their replies. The total reply count still reflects the public discussion. Site owners can add a separate comma-separated list through the Flarum setting **blenderrus-structured-data.site_excluded_users**.

## How page selection works

- Only guest requests produce markup. Always inspect the HTML source while signed out. Reload after navigating within the single-page app.
- A later page points to the original discussion and contains only the replies on that page. Quoted and preloaded posts outside the current page are skipped.
- Posts without a public author, hidden posts and rendering failures are skipped. The opening post needs text or an absolute HTTP(S) image URL. Video-only embeds without either are skipped.
- Likes use the optional likesCount attribute. Views require a numeric viewCount from a compatible extension. Missing statistics are omitted.
- Discussion lists require a standard list of discussion resources. Custom category dashboards may supply other data and receive no markup.

## Verify

Inspect a topic with several replies, a later page and a profile. Check the source using the [Rich Results Test](https://search.google.com/test/rich-results) and the [Schema.org validator](https://validator.schema.org/). Follow Google's guidance for [discussion forums](https://developers.google.com/search/docs/appearance/structured-data/discussion-forum) and [profile pages](https://developers.google.com/search/docs/appearance/structured-data/profile-page). Search appearance is at Google's discretion.

## Development

Run these commands in the standalone extension checkout. The test setup resets its test database. Use a disposable SQLite database.

    composer install
    DB_DRIVER=sqlite composer test:setup
    composer test
    composer analyse:phpstan
    node tests/admin.mjs

The admin script uses the Flarum module registry directly. No frontend build is required.

## License

[MIT](LICENSE) © Grigoriy Skidan
