/**
 * Isolated Aiven MySQL Database Creator & Importer (Node.js)
 *
 * Purpose:
 *   Creates a dedicated MySQL database (default: water_billing_db) so that
 *   tables from your other websites on Aiven never collide or mix.
 *
 * Usage:
 *   1) npm install
 *   2) Set env vars (or pass via .env):
 *      DB_SERVER, DB_PORT, DB_USERNAME, DB_PASSWORD, DB_NAME=water_billing_db, DB_SSL=true
 *   3) node create_aiven_db.js
 */

const fs = require('fs');
const path = require('path');

let mysql;
try {
  mysql = require('mysql2/promise');
} catch (err) {
  console.error('❌ "mysql2" package installed nahi hai. Pehle run karein: npm install');
  process.exit(1);
}

// Load optional .env file if present in project root
const envPath = path.join(__dirname, '.env');
if (fs.existsSync(envPath)) {
  const lines = fs.readFileSync(envPath, 'utf8').split(/\r?\n/);
  for (const line of lines) {
    const trimmed = line.trim();
    if (!trimmed || trimmed.startsWith('#')) continue;
    const eqIdx = trimmed.indexOf('=');
    if (eqIdx === -1) continue;
    const key = trimmed.slice(0, eqIdx).trim();
    const val = trimmed.slice(eqIdx + 1).trim().replace(/^["']|["']$/g, '');
    if (!process.env[key]) process.env[key] = val;
  }
}

const DB_SERVER = process.env.DB_SERVER || process.env.DB_HOST || '';
const DB_PORT = parseInt(process.env.DB_PORT || '3306', 10);
const DB_USERNAME = process.env.DB_USERNAME || process.env.DB_USER || '';
const DB_PASSWORD = process.env.DB_PASSWORD || process.env.DB_PASS || '';
const DB_NAME = (process.env.DB_NAME || 'water_billing_db').replace(/`/g, '');
const DB_SSL = (process.env.DB_SSL || 'true').toLowerCase() !== 'false';

if (!DB_SERVER || !DB_USERNAME || !DB_PASSWORD) {
  console.error('❌ Missing credentials!');
  console.error('Please set DB_SERVER, DB_PORT, DB_USERNAME, DB_PASSWORD (and optional DB_NAME=water_billing_db).');
  console.error('Example PowerShell:');
  console.error('  $env:DB_SERVER="mysql-xxxx.aivencloud.com"; $env:DB_PORT="26284"; $env:DB_USERNAME="avnadmin"; $env:DB_PASSWORD="your_password"; $env:DB_NAME="water_billing_db"; node create_aiven_db.js');
  process.exit(1);
}

if (DB_NAME.toLowerCase() === 'defaultdb') {
  console.error('❌ Blocked: "defaultdb" use karna mana hai kyunki usme aapki purani websites ka data hai! DB_NAME="water_billing_db" use karein.');
  process.exit(1);
}

function normalizeSqlForAiven(rawSql) {
  let sql = rawSql.replace(/\r\n/g, '\n').replace(/\r/g, '\n');

  // InnoDB + IF NOT EXISTS
  sql = sql.replace(/ENGINE=MyISAM/gi, 'ENGINE=InnoDB');
  sql = sql.replace(/CREATE\s+TABLE\s+`(\w+)`\s*\(/gi, 'CREATE TABLE IF NOT EXISTS `$1` (');

  // Inline PRIMARY KEY (`id`) for Aiven sql_require_primary_key = ON
  sql = sql.replace(
    /CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+`(\w+)`\s*\(([\s\S]*?)\)\s*ENGINE=/gi,
    (full, table, body) => {
      if (!/PRIMARY\s+KEY/i.test(body) && /`id`\s+int\([^)]+\)\s+NOT\s+NULL/i.test(body)) {
        body = body.replace(/(`id`\s+int\([^)]+\)\s+NOT\s+NULL)/i, '$1 AUTO_INCREMENT PRIMARY KEY');
      }
      return `CREATE TABLE IF NOT EXISTS \`${table}\` (${body}) ENGINE=`;
    }
  );

  // Strip redundant ALTER TABLE primary key / auto_increment statements
  sql = sql.replace(/ALTER\s+TABLE\s+`\w+`\s+ADD\s+PRIMARY\s+KEY\s*\(`id`\)\s*;/gi, '');
  sql = sql.replace(/ALTER\s+TABLE\s+`\w+`\s+MODIFY\s+`id`[\s\S]*?AUTO_INCREMENT[\s\S]*?;/gi, '');

  // Strip comments
  sql = sql
    .split('\n')
    .filter((l) => !l.trim().startsWith('--'))
    .join('\n');
  sql = sql.replace(/\/\*(?!\!)[\s\S]*?\*\//g, '');

  // Split safely by semicolon outside quotes
  const statements = [];
  let buffer = '';
  let inSingle = false;
  let inDouble = false;
  for (let i = 0; i < sql.length; i++) {
    const ch = sql[i];
    const prev = i > 0 ? sql[i - 1] : '';
    if (ch === "'" && !inDouble && prev !== '\\') inSingle = !inSingle;
    else if (ch === '"' && !inSingle && prev !== '\\') inDouble = !inDouble;

    if (ch === ';' && !inSingle && !inDouble) {
      const stmt = buffer.trim();
      if (stmt && !/^(SET\s+AUTOCOMMIT|START\s+TRANSACTION|COMMIT|\/\*!40101)/i.test(stmt)) {
        statements.push(stmt);
      }
      buffer = '';
    } else {
      buffer += ch;
    }
  }
  if (buffer.trim() && !/^(SET\s+AUTOCOMMIT|START\s+TRANSACTION|COMMIT|\/\*!40101)/i.test(buffer.trim())) {
    statements.push(buffer.trim());
  }
  return statements;
}

async function main() {
  const sqlFile = path.join(__dirname, 'Water_Billing_System', 'Water_Billing_System', 'sourcecodester_wbsdb.sql');
  if (!fs.existsSync(sqlFile)) {
    throw new Error(`SQL dump not found at ${sqlFile}`);
  }

  console.log(`🔌 Connecting to Aiven MySQL ${DB_SERVER}:${DB_PORT} (SSL=${DB_SSL})...`);
  const conn = await mysql.createConnection({
    host: DB_SERVER,
    port: DB_PORT,
    user: DB_USERNAME,
    password: DB_PASSWORD,
    ssl: DB_SSL ? { rejectUnauthorized: false } : undefined,
    connectTimeout: 15000,
  });

  try {
    await conn.query(`CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`);
    await conn.query(`USE \`${DB_NAME}\``);
    console.log(`✅ Isolated database "${DB_NAME}" created/selected!`);

    await conn.query('SET FOREIGN_KEY_CHECKS=0');
    await conn.query("SET SESSION sql_mode='NO_AUTO_VALUE_ON_ZERO'");

    const rawSql = fs.readFileSync(sqlFile, 'utf8');
    const statements = normalizeSqlForAiven(rawSql);

    let okCount = 0;
    let skipCount = 0;
    for (const stmt of statements) {
      try {
        await conn.query(stmt);
        okCount++;
      } catch (err) {
        if (err.errno === 1062 || err.errno === 1050) {
          skipCount++;
        } else {
          throw err;
        }
      }
    }
    await conn.query('SET FOREIGN_KEY_CHECKS=1');
    console.log(`✅ Schema imported: ${okCount} statements executed (${skipCount} duplicates skipped).`);

    const [tables] = await conn.query('SHOW TABLES');
    console.log('📋 Tables in', DB_NAME + ':', tables.map((r) => Object.values(r)[0]).join(', '));

    const [admins] = await conn.query("SELECT id, username, name FROM `user` WHERE username = 'admin'");
    console.log('👤 Admin account check:', admins.length > 0 ? admins[0] : 'Not found');
  } finally {
    await conn.end();
  }
}

main().catch((err) => {
  console.error('❌ Error:', err.message);
  process.exit(1);
});
