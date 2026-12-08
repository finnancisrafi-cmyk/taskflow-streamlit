import sqlite3
import os
import hashlib
import hmac
from contextlib import contextmanager

DB_PATH = os.environ.get('TASKFLOW_DB', 'taskflow.sqlite3')

@contextmanager
def db():
    conn = sqlite3.connect(DB_PATH, timeout=15)
    conn.row_factory = sqlite3.Row
    conn.execute('PRAGMA foreign_keys = ON')
    try:
        with conn:
            yield conn
    finally:
        conn.close()

def init():
    with db() as c:
        c.executescript('''CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY, name TEXT NOT NULL, email TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL);
        CREATE TABLE IF NOT EXISTS tasks (
        id INTEGER PRIMARY KEY, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        title TEXT NOT NULL, description TEXT NOT NULL,
        priority TEXT NOT NULL CHECK(priority IN ('Rendah','Sedang','Tinggi')),
        due_date TEXT NOT NULL,
        status TEXT NOT NULL CHECK(status IN ('Belum','Sedang','Selesai')));
        CREATE INDEX IF NOT EXISTS ix_tasks ON tasks(user_id,due_date);''')

def hash_password(password):
    salt = os.urandom(16)
    digest = hashlib.pbkdf2_hmac('sha256',password.encode(),salt,600000)
    return salt.hex() + ':' + digest.hex()

def register(name,email,password):
    with db() as c:
        c.execute('INSERT INTO users(name,email,password) VALUES(?,?,?)', (name.strip(),email.strip().lower(),hash_password(password)))

def login(email,password):
    with db() as c:
        u = c.execute('SELECT * FROM users WHERE email=?',(email.strip().lower(),)).fetchone()
    if u:
        salt,digest = u['password'].split(':')
        actual = hashlib.pbkdf2_hmac('sha256',password.encode(),bytes.fromhex(salt),600000).hex()
        if hmac.compare_digest(actual,digest):
            return {'id':u['id'],'name':u['name']}
    return None

def tasks(uid,search='',status='',priority=''):
    q='SELECT * FROM tasks WHERE user_id=?'; p=[uid]
    if search:
        q+=' AND (title LIKE ? OR description LIKE ?)'; p.extend(['%'+search+'%']*2)
    if status: q+=' AND status=?'; p.append(status)
    if priority: q+=' AND priority=?'; p.append(priority)
    with db() as c:
        return [dict(r) for r in c.execute(q+' ORDER BY due_date ASC,id DESC',p)]

def save(uid,title,description,priority,due_date,status,task_id=None):
    with db() as c:
        values=(title.strip(),description.strip(),priority,str(due_date),status)
        if task_id is None:
            c.execute('INSERT INTO tasks(title,description,priority,due_date,status,user_id) VALUES(?,?,?,?,?,?)',values+(uid,))
        else:
            c.execute('UPDATE tasks SET title=?,description=?,priority=?,due_date=?,status=? WHERE user_id=? AND id=?',values+(uid,task_id))

def delete(uid,task_id):
    with db() as c:
        c.execute('DELETE FROM tasks WHERE user_id=? AND id=?',(uid,task_id))
