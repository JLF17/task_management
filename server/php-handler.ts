import { Request, Response } from 'express';
import { exec } from 'child_process';
import path from 'path';
import fs from 'fs';

export function handlePHP(req: Request, res: Response) {
  const phpFile = req.path === '/' ? '/login.php' : req.path;
  let filePath = path.join(process.cwd(), 'public', phpFile.replace(/^\//, ''));
  
  // Add .php extension if not present
  if (!filePath.endsWith('.php')) {
    filePath += '.php';
  }
  
  // Check if PHP file exists
  if (!fs.existsSync(filePath)) {
    res.status(404).send('PHP file not found');
    return;
  }

  // Set environment variables for PHP
  const env: Record<string, string> = {
    ...process.env,
    REQUEST_METHOD: req.method,
    REQUEST_URI: req.originalUrl,
    QUERY_STRING: req.url.split('?')[1] || '',
    HTTP_HOST: req.get('host') || '',
    SERVER_NAME: req.get('host')?.split(':')[0] || '',
    SCRIPT_NAME: phpFile,
    SCRIPT_FILENAME: filePath
  };

  // Build PHP command with environment simulation
  let phpCommand = `cd "${path.join(process.cwd(), 'public')}" && php -r "
    \$_SERVER['REQUEST_METHOD'] = '${req.method}';
    \$_SERVER['REQUEST_URI'] = '${req.originalUrl}';
    \$_SERVER['HTTP_HOST'] = '${req.get('host') || ''}';
    \$_SERVER['SERVER_NAME'] = '${req.get('host')?.split(':')[0] || ''}';
    `;

  // Add POST data if present
  if (req.method === 'POST' && req.body) {
    for (const [key, value] of Object.entries(req.body)) {
      phpCommand += `\$_POST['${key}'] = '${String(value).replace(/'/g, "\\'")}'; `;
    }
  }

  phpCommand += `include '${path.basename(filePath)}'; "`;

  exec(phpCommand, { env }, (error, stdout, stderr) => {
    if (error) {
      console.error('PHP execution error:', error);
      console.error('PHP stderr:', stderr);
      res.status(500).send('PHP execution error');
      return;
    }

    if (stderr) {
      console.warn('PHP warnings:', stderr);
    }

    const output = stdout.toString();
    
    // Check for Location header in output (simple text match)
    if (output.includes('Location: ')) {
      const locationMatch = output.match(/Location:\s*([^\r\n]+)/);
      if (locationMatch) {
        const redirectUrl = locationMatch[1].trim();
        res.redirect(redirectUrl);
        return;
      }
    }

    // Set content type and send response
    res.set('Content-Type', 'text/html; charset=utf-8');
    res.send(output);
  });
}