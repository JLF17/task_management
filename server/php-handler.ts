import { Request, Response } from 'express';
import { exec } from 'child_process';
import path from 'path';
import fs from 'fs';

export function handlePHP(req: Request, res: Response) {
  const phpFile = req.path === '/' ? '/login.php' : req.path;
  const filePath = path.join(process.cwd(), 'public', phpFile.replace(/^\//, '') + (phpFile.endsWith('.php') ? '' : '.php'));
  
  // Check if PHP file exists
  if (!fs.existsSync(filePath)) {
    // Try without .php extension
    const alternativeFile = path.join(process.cwd(), 'public', phpFile.replace(/^\//, ''));
    if (!fs.existsSync(alternativeFile)) {
      res.status(404).send('PHP file not found');
      return;
    }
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

  // Add POST data if present
  let phpCommand = `php "${filePath}"`;
  
  if (req.method === 'POST' && req.body) {
    // Convert POST data to PHP format
    const postData = new URLSearchParams(req.body).toString();
    env.CONTENT_LENGTH = postData.length.toString();
    env.CONTENT_TYPE = 'application/x-www-form-urlencoded';
    phpCommand = `echo "${postData}" | ${phpCommand}`;
  }

  exec(phpCommand, { env, cwd: path.join(process.cwd(), 'public') }, (error, stdout, stderr) => {
    if (error) {
      console.error('PHP execution error:', error);
      res.status(500).send('PHP execution error: ' + error.message);
      return;
    }

    if (stderr) {
      console.error('PHP stderr:', stderr);
    }

    // Parse PHP output for headers and body
    const output = stdout.toString();
    const headerEndIndex = output.indexOf('\r\n\r\n');
    
    if (headerEndIndex !== -1) {
      const headers = output.substring(0, headerEndIndex);
      const body = output.substring(headerEndIndex + 4);
      
      // Parse headers
      headers.split('\r\n').forEach(header => {
        const colonIndex = header.indexOf(':');
        if (colonIndex !== -1) {
          const name = header.substring(0, colonIndex).trim();
          const value = header.substring(colonIndex + 1).trim();
          if (name.toLowerCase() === 'location') {
            res.redirect(value);
            return;
          }
          res.set(name, value);
        }
      });
      
      res.send(body);
    } else {
      // No headers, just send the output
      res.set('Content-Type', 'text/html');
      res.send(output);
    }
  });
}