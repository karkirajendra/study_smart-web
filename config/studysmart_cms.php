<?php

/*
| CMS record types for the StudySmart admin (copied from the consultancy CMS modules: blog, news, notices,
| downloads, media library, galleries, sliders, popups, menus, team, services, certifications, vacancies).
|
| Each type lists its fields. The admin app builds its forms and tables from this list, and the API validates
| against it. A field whose key starts with "data." is stored in the record's JSON `data` column.
|
| Field types: text, textarea, url, image (uploaded image URL), file (uploaded document URL), number, bool,
| date, datetime, select (with `options`).
|
| `public` says where the type appears on the student site: [path, detail] where `path` is the list URL segment
| and `detail` is true when each record has its own page at /{path}/{slug}.
*/

return [
    'types' => [
        'blog_category' => [
            'label' => 'Blog categories',
            'group' => 'Blog',
            'slugged' => true,
            'public' => null,
            'fields' => [
                ['key' => 'title', 'label' => 'Name', 'type' => 'text', 'required' => true],
                ['key' => 'summary', 'label' => 'Description', 'type' => 'textarea'],
                ['key' => 'position', 'label' => 'Position', 'type' => 'number'],
                ['key' => 'is_published', 'label' => 'Shown on the site', 'type' => 'bool'],
            ],
        ],
        'blog_post' => [
            'label' => 'Blog posts',
            'group' => 'Blog',
            'slugged' => true,
            'public' => ['path' => 'blog', 'detail' => true],
            'fields' => [
                ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true],
                ['key' => 'summary', 'label' => 'Short summary', 'type' => 'textarea'],
                ['key' => 'body', 'label' => 'Article', 'type' => 'textarea', 'required' => true],
                ['key' => 'image_url', 'label' => 'Cover image', 'type' => 'image'],
                ['key' => 'data.category', 'label' => 'Category', 'type' => 'text'],
                ['key' => 'data.author', 'label' => 'Author', 'type' => 'text'],
                ['key' => 'published_at', 'label' => 'Publish date', 'type' => 'datetime'],
                ['key' => 'is_published', 'label' => 'Published', 'type' => 'bool'],
            ],
        ],
        'news_update' => [
            'label' => 'News and updates',
            'group' => 'Blog',
            'slugged' => true,
            'public' => ['path' => 'news', 'detail' => true],
            'fields' => [
                ['key' => 'title', 'label' => 'Headline', 'type' => 'text', 'required' => true],
                ['key' => 'summary', 'label' => 'Short summary', 'type' => 'textarea'],
                ['key' => 'body', 'label' => 'Details', 'type' => 'textarea'],
                ['key' => 'published_at', 'label' => 'Publish date', 'type' => 'datetime'],
                ['key' => 'is_published', 'label' => 'Published', 'type' => 'bool'],
            ],
        ],
        'notice' => [
            'label' => 'Notices',
            'group' => 'Blog',
            'slugged' => false,
            'public' => ['path' => 'notices', 'detail' => false],
            'fields' => [
                ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true],
                ['key' => 'body', 'label' => 'Notice', 'type' => 'textarea', 'required' => true],
                ['key' => 'url', 'label' => 'Link (optional)', 'type' => 'url'],
                ['key' => 'published_at', 'label' => 'Show from', 'type' => 'datetime'],
                ['key' => 'data.expires_on', 'label' => 'Hide after', 'type' => 'date'],
                ['key' => 'is_published', 'label' => 'Published', 'type' => 'bool'],
            ],
        ],
        'download' => [
            'label' => 'Downloads',
            'group' => 'Media',
            'slugged' => false,
            'public' => ['path' => 'downloads', 'detail' => false],
            'fields' => [
                ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true],
                ['key' => 'summary', 'label' => 'Description', 'type' => 'textarea'],
                ['key' => 'file_url', 'label' => 'File', 'type' => 'file', 'required' => true],
                ['key' => 'data.category', 'label' => 'Category', 'type' => 'text'],
                ['key' => 'position', 'label' => 'Position', 'type' => 'number'],
                ['key' => 'is_published', 'label' => 'Shown on the site', 'type' => 'bool'],
            ],
        ],
        'album' => [
            'label' => 'Galleries',
            'group' => 'Media',
            'slugged' => true,
            'public' => ['path' => 'gallery', 'detail' => true],
            'fields' => [
                ['key' => 'title', 'label' => 'Gallery name', 'type' => 'text', 'required' => true],
                ['key' => 'summary', 'label' => 'Description', 'type' => 'textarea'],
                ['key' => 'image_url', 'label' => 'Cover image', 'type' => 'image'],
                ['key' => 'position', 'label' => 'Position', 'type' => 'number'],
                ['key' => 'is_published', 'label' => 'Shown on the site', 'type' => 'bool'],
            ],
        ],
        'album_image' => [
            'label' => 'Gallery images',
            'group' => 'Media',
            'slugged' => false,
            'public' => null,
            'fields' => [
                ['key' => 'title', 'label' => 'Caption', 'type' => 'text'],
                ['key' => 'image_url', 'label' => 'Image', 'type' => 'image', 'required' => true],
                ['key' => 'data.album', 'label' => 'Gallery (slug)', 'type' => 'text', 'required' => true],
                ['key' => 'position', 'label' => 'Position', 'type' => 'number'],
                ['key' => 'is_published', 'label' => 'Shown on the site', 'type' => 'bool'],
            ],
        ],
        'media' => [
            'label' => 'Media library',
            'group' => 'Media',
            'slugged' => false,
            'public' => null,
            'fields' => [
                ['key' => 'title', 'label' => 'Name', 'type' => 'text', 'required' => true],
                ['key' => 'file_url', 'label' => 'File', 'type' => 'file', 'required' => true],
                ['key' => 'data.alt', 'label' => 'Alt text', 'type' => 'text'],
            ],
        ],
        'slider' => [
            'label' => 'Sliders',
            'group' => 'Site content',
            'slugged' => false,
            'public' => null,
            'fields' => [
                ['key' => 'title', 'label' => 'Heading', 'type' => 'text', 'required' => true],
                ['key' => 'summary', 'label' => 'Sub-heading', 'type' => 'textarea'],
                ['key' => 'image_url', 'label' => 'Banner image', 'type' => 'image', 'required' => true],
                ['key' => 'url', 'label' => 'Button link', 'type' => 'url'],
                ['key' => 'data.button_label', 'label' => 'Button text', 'type' => 'text'],
                ['key' => 'position', 'label' => 'Position', 'type' => 'number'],
                ['key' => 'is_published', 'label' => 'Shown on the site', 'type' => 'bool'],
            ],
        ],
        'popup' => [
            'label' => 'Popups',
            'group' => 'Site content',
            'slugged' => false,
            'public' => null,
            'fields' => [
                ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true],
                ['key' => 'body', 'label' => 'Message', 'type' => 'textarea', 'required' => true],
                ['key' => 'url', 'label' => 'Link (optional)', 'type' => 'url'],
                ['key' => 'data.show_from', 'label' => 'Show from', 'type' => 'date'],
                ['key' => 'data.show_until', 'label' => 'Show until', 'type' => 'date'],
                ['key' => 'is_published', 'label' => 'Shown on the site', 'type' => 'bool'],
            ],
        ],
        'menu_item' => [
            'label' => 'Menu items',
            'group' => 'Site content',
            'slugged' => false,
            'public' => null,
            'fields' => [
                ['key' => 'title', 'label' => 'Label', 'type' => 'text', 'required' => true],
                ['key' => 'url', 'label' => 'Link', 'type' => 'text', 'required' => true],
                ['key' => 'data.menu', 'label' => 'Menu', 'type' => 'select', 'required' => true, 'options' => ['header', 'footer']],
                ['key' => 'position', 'label' => 'Position', 'type' => 'number'],
                ['key' => 'is_published', 'label' => 'Shown on the site', 'type' => 'bool'],
            ],
        ],
        'team_member' => [
            'label' => 'Team',
            'group' => 'Site content',
            'slugged' => false,
            'public' => ['path' => 'team', 'detail' => false],
            'fields' => [
                ['key' => 'title', 'label' => 'Name', 'type' => 'text', 'required' => true],
                ['key' => 'summary', 'label' => 'Role', 'type' => 'text'],
                ['key' => 'body', 'label' => 'Bio', 'type' => 'textarea'],
                ['key' => 'image_url', 'label' => 'Photo', 'type' => 'image'],
                ['key' => 'position', 'label' => 'Position', 'type' => 'number'],
                ['key' => 'is_published', 'label' => 'Shown on the site', 'type' => 'bool'],
            ],
        ],
        'service' => [
            'label' => 'Our services',
            'group' => 'Site content',
            'slugged' => false,
            'public' => ['path' => 'services', 'detail' => false],
            'fields' => [
                ['key' => 'title', 'label' => 'Service', 'type' => 'text', 'required' => true],
                ['key' => 'summary', 'label' => 'Short description', 'type' => 'textarea'],
                ['key' => 'body', 'label' => 'Details', 'type' => 'textarea'],
                ['key' => 'image_url', 'label' => 'Image', 'type' => 'image'],
                ['key' => 'url', 'label' => 'Link (optional)', 'type' => 'url'],
                ['key' => 'position', 'label' => 'Position', 'type' => 'number'],
                ['key' => 'is_published', 'label' => 'Shown on the site', 'type' => 'bool'],
            ],
        ],
        'certification' => [
            'label' => 'Certifications',
            'group' => 'Site content',
            'slugged' => false,
            'public' => ['path' => 'certifications', 'detail' => false],
            'fields' => [
                ['key' => 'title', 'label' => 'Certificate', 'type' => 'text', 'required' => true],
                ['key' => 'body', 'label' => 'Description', 'type' => 'textarea'],
                ['key' => 'image_url', 'label' => 'Image', 'type' => 'image'],
                ['key' => 'url', 'label' => 'Verification link', 'type' => 'url'],
                ['key' => 'position', 'label' => 'Position', 'type' => 'number'],
                ['key' => 'is_published', 'label' => 'Shown on the site', 'type' => 'bool'],
            ],
        ],
        'vacancy' => [
            'label' => 'Vacancies (careers)',
            'group' => 'Careers',
            'slugged' => true,
            'public' => ['path' => 'vacancies', 'detail' => true],
            'fields' => [
                ['key' => 'title', 'label' => 'Job title', 'type' => 'text', 'required' => true],
                ['key' => 'summary', 'label' => 'Short description', 'type' => 'textarea'],
                ['key' => 'body', 'label' => 'Full description', 'type' => 'textarea', 'required' => true],
                ['key' => 'data.location', 'label' => 'Location', 'type' => 'text'],
                ['key' => 'data.deadline', 'label' => 'Closing date', 'type' => 'date'],
                ['key' => 'is_published', 'label' => 'Open for applications', 'type' => 'bool'],
            ],
        ],
    ],

    /** Upload rules for media, downloads and other files. */
    'uploads' => [
        'max_kb' => 10240,
        'image_mimes' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
        'file_mimes' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'zip', 'jpg', 'jpeg', 'png', 'webp'],
        'resume_mimes' => ['pdf', 'doc', 'docx'],
    ],
];
