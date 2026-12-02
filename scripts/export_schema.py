"""Exporteert alleen het schema (geen data) van een lokale MySQL-database."""
import getpass, sys
import pymysql

db = input("Databasenaam (bv. pechverhelping): ").strip()
user = input("Gebruiker [root]: ").strip() or "root"
pw = getpass.getpass("Wachtwoord: ")

con = pymysql.connect(host="localhost", port=3306, user=user, password=pw, database=db)
cur = con.cursor()
out = [f"-- Schema van {db} (zonder data)\n",
       f"CREATE DATABASE IF NOT EXISTS `{db}`;\nUSE `{db}`;\n\nSET FOREIGN_KEY_CHECKS=0;\n"]

cur.execute("SHOW FULL TABLES")
rows = cur.fetchall()
tables = [r[0] for r in rows if r[1] == "BASE TABLE"]
views = [r[0] for r in rows if r[1] == "VIEW"]

for t in tables:
    cur.execute(f"SHOW CREATE TABLE `{t}`")
    ddl = cur.fetchone()[1]
    out.append(f"\n-- Tabel {t}\nDROP TABLE IF EXISTS `{t}`;\n{ddl};\n")
for v in views:
    cur.execute(f"SHOW CREATE VIEW `{v}`")
    ddl = cur.fetchone()[1]
    out.append(f"\n-- View {v}\n{ddl};\n")
for kind in ("PROCEDURE", "FUNCTION"):
    cur.execute(f"SHOW {kind} STATUS WHERE Db=%s", (db,))
    for r in cur.fetchall():
        cur.execute(f"SHOW CREATE {kind} `{r[1]}`")
        body = cur.fetchone()[2]
        out.append(f"\nDELIMITER $$\n{body}$$\nDELIMITER ;\n")
cur.execute("SHOW TRIGGERS")
for r in cur.fetchall():
    cur.execute(f"SHOW CREATE TRIGGER `{r[0]}`")
    out.append(f"\nDELIMITER $$\n{cur.fetchone()[2]}$$\nDELIMITER ;\n")

out.append("\nSET FOREIGN_KEY_CHECKS=1;\n")
with open("schema.sql", "w", encoding="utf-8") as f:
    f.write("".join(out))
print(f"Klaar: schema.sql ({len(tables)} tabellen, {len(views)} views)")
