// PreToolUse hook: blocks every tool call that touches a secret or environment file
// (file tools by path, shell tools by command text). Templates stay allowed:
// .env.example and config/env.example.php. Exit code 2 = blocked, stderr goes to Claude.
let input = '';
process.stdin.on('data', (chunk) => (input += chunk));
process.stdin.on('end', () => {
  let toolInput = {};
  try {
    toolInput = JSON.parse(input).tool_input ?? {};
  } catch {
    process.exit(0);
  }
  const text = ['file_path', 'path', 'command', 'glob', 'pattern', 'notebook_path']
    .map((key) => toolInput[key])
    .filter((value) => typeof value === 'string')
    .join('\n')
    .replace(/\.env\.example\b/g, '')
    .replace(/env\.example\.php\b/g, '');

  const sep = `(^|[\\s/\\\\'"\`=:;,(*])`;
  const blocked = [
    // `.env` as a file name: at the start or after a separator, so import.meta.env / process.env pass
    new RegExp(`${sep}\\.env(\\.[\\w.-]+)?(?![\\w.-])`, 'm'),
    // api settings with secrets or machine specific values
    new RegExp(`${sep}env\\.php\\b`, 'm'),
    new RegExp(`${sep}local\\.(dev|all|prod[\\w.-]*)\\.php\\b`, 'm'),
    // keys and certificates (not `.key`: too common in code, e.g. `item.key`)
    /resources[/\\]+keys\b/,
    /\.(pem|p12|pfx|ppk)(?![\w-])/,
  ];

  if (blocked.some((pattern) => pattern.test(text))) {
    process.stderr.write(
      'Blocked: secret and environment files must not be read, edited or deleted ' +
        '(only .env.example and config/env.example.php). Put new or changed settings into ' +
        'the template; the real files are edited by hand.\n'
    );
    process.exit(2);
  }
  process.exit(0);
});
