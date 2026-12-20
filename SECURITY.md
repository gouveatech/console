# Security Policy

## Supported versions

The current development line is the only supported line before the first stable release.

## Reporting a vulnerability

Please use the private reporting option on the [GitHub Security page](https://github.com/gouveatech/console/security) for this repository. Do not include credentials or customer data in reports.

## Security behavior

Console does not invoke a shell, discover classes from user input, or echo raw invalid values in parser errors. It places limits on token count and size, strips terminal control sequences from displayed text, redacts fields marked sensitive during input introspection, and sanitizes unexpected exceptions by default. Applications should still avoid printing credentials and should validate command authorization at the application boundary.

The default stream prompt cannot hide terminal echo for password input and therefore rejects secret reads. Supply a secure, platform-tested `PromptInterface` implementation for that feature. Do not use CLI history or process arguments for secrets.
