#!/usr/bin/env python3
"""Compare a fresh schema with an upgrade on a disposable loopback MariaDB server."""

import argparse
import os
from pathlib import Path
import subprocess
import uuid


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--mysql", default="mysql", help="MySQL or MariaDB client executable")
    parser.add_argument("--port", required=True, type=int, choices=range(1, 65536), metavar="PORT")
    parser.add_argument("--user", default="root")
    args = parser.parse_args()
    environment = os.environ.copy()
    environment["MYSQL_PWD"] = environment.get("BLUELEARN_CI_DB_PASSWORD", "")
    connection = [args.mysql, "--no-defaults", "--protocol=tcp", "--host=127.0.0.1",
                  f"--port={args.port}", f"--user={args.user}", "--default-character-set=utf8mb4",
                  "--batch", "--skip-column-names"]

    def mysql(sql, database=None):
        command = connection + ([database] if database else [])
        result = subprocess.run(command, input=sql.encode("utf-8"), stdout=subprocess.PIPE,
                                check=True, env=environment)
        return result.stdout

    config = Path(__file__).resolve().parents[1]/"config"/"database"
    full = (config/"schema.sql").read_text(encoding="utf-8")
    before = full.split("-- Apply to a backed-up existing development database;", 1)[0]
    # Migration 005 was incorporated into the base table and index instead of appended.
    before = before.replace("`active_user` tinyint(1) NOT NULL,\n  `read_at` datetime DEFAULT NULL",
                            "`active_user` tinyint(1) NOT NULL")
    before = before.replace("`receiver_id_fk` (`receiver_id`),\n  ADD KEY `idx_bl_messages_unread` (`receiver_id`,`read_at`,`sender_id`)",
                            "`receiver_id_fk` (`receiver_id`)")
    if before == full or "read_at" in before:
        raise RuntimeError("The historical baseline needs to be updated with the consolidated schema.")
    migrations = sorted((config/"migrations").glob("00[1-9]_*.sql")) + sorted((config/"migrations").glob("01[0-2]_*.sql"))
    if len(migrations) != 12:
        raise RuntimeError("Expected migrations 001 through 012.")

    def migrate(database):
        for path in migrations:
            mysql(path.read_text(encoding="utf-8"), database)

    run = "bluelearn_ci_" + uuid.uuid4().hex
    fresh = run + "_fresh"
    upgraded = run + "_upgrade"
    created = []
    try:
        for database in (fresh, upgraded):
            mysql(f"CREATE DATABASE `{database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci")
            created.append(database)
        mysql(full, fresh)
        mysql(before, upgraded)
        mysql("INSERT INTO announcements(title,content) VALUES ('Migration fixture','Preserve this record')", upgraded)
        migrate(upgraded)
        retained = mysql("SELECT COUNT(*) FROM announcements WHERE title='Migration fixture' AND author_teacher_id IS NULL", upgraded)
        if retained.strip() != b"1":
            raise RuntimeError("The upgrade changed the announcement fixture.")

        comparisons = (
            ("columns", "SELECT table_name,column_name,column_type,is_nullable,column_default,"
                        "extra,character_set_name,collation_name FROM information_schema.columns "
                        "WHERE table_schema=DATABASE() ORDER BY table_name,column_name"),
            ("indexes", "SELECT table_name,index_name,non_unique,seq_in_index,column_name,index_type "
                        "FROM information_schema.statistics WHERE table_schema=DATABASE() "
                        "ORDER BY table_name,index_name,seq_in_index"),
            ("keys", "SELECT table_name,constraint_name,column_name,referenced_table_name,referenced_column_name "
                     "FROM information_schema.key_column_usage WHERE table_schema=DATABASE() "
                     "ORDER BY table_name,constraint_name,ordinal_position"),
            ("referential actions", "SELECT table_name,constraint_name,update_rule,delete_rule "
                                    "FROM information_schema.referential_constraints "
                                    "WHERE constraint_schema=DATABASE() ORDER BY table_name,constraint_name"),
        )
        for label, query in comparisons:
            if mysql(query, fresh) != mysql(query, upgraded):
                raise RuntimeError(f"Fresh and upgraded {label} differ.")
        # Replay against the fresh install with a registration hash already in use.
        verification_hash = "a" * 64
        mysql(
            "INSERT INTO users (username,email,password,role,fname,mname,lname,number,age,gender,verification_code) "
            f"VALUES ('migration_fixture','fixture@example.test','fixture','student','Test','','User','1234',18,'N/A','{verification_hash}')",
            fresh,
        )
        migrate(fresh)
        retained_hash = mysql("SELECT verification_code FROM users WHERE username='migration_fixture'", fresh)
        if retained_hash.strip() != verification_hash.encode("ascii"):
            raise RuntimeError("Replaying the migrations changed the verification hash.")

        # Recreate a partially applied state while leaving related columns present.
        mysql("""
            ALTER TABLE announcements DROP FOREIGN KEY fk_announcements_author, DROP INDEX idx_announcements_author;
            ALTER TABLE admin_account DROP COLUMN last_failed;
            ALTER TABLE messages DROP INDEX idx_bl_messages_unread;
            ALTER TABLE courses DROP COLUMN learning_outcomes;
            ALTER TABLE tasks DROP INDEX bl_task_publication;
            DROP TABLE course_content_revisions;
        """, fresh)
        migrate(fresh)
        for label, query in comparisons:
            if mysql(query, fresh) != mysql(query, upgraded):
                raise RuntimeError(f"Replaying migrations after a partial import left different {label}.")
        print("PASS: Fresh import, legacy upgrade, full replay and partial import recovery agree.")
        print("PASS: Existing announcement and registration hash were preserved.")
    finally:
        for database in reversed(created):
            mysql(f"DROP DATABASE `{database}`")


if __name__ == "__main__":
    main()
