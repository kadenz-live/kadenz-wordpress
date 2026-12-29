# Security policy

## Reporting a problem

Please do not open a public issue for a security problem. Use **Security > Report a vulnerability** in this repository, or write to kontakt@kadenz.live. Only the maintainers see the report.

You get an answer as soon as we can, normally within a week. Please give us time to publish a fix before you write about the problem.

## Scope

- In scope: the plugin in this repository, its package and its workflows.
- Not in scope: WordPress itself, other plugins and themes. Please report those to their authors.
- Problems of kadenz.live can be reported the same way.

## How the plugin protects a website

- The answer of Kadenz is treated as foreign input: only listed tags and attributes pass, links lead only to kadenz.live, pictures come only from the picture storage of Kadenz or kadenz.live.
- Requests go only to fixed https addresses, without redirects, with limits for time and size.
- Copies of pictures are stored only if their bytes are JPEG, PNG or WebP.
- The plugin has no account, key or password for Kadenz.

## Supported versions

Only the latest release gets fixes.
