PRAGMA foreign_keys=ON;
CREATE TABLE IF NOT EXISTS students(roll TEXT PRIMARY KEY NOT NULL, name TEXT NOT NULL, year INTEGER NOT NULL CHECK(year BETWEEN 1 AND 4), section TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS attendance(roll TEXT REFERENCES students(roll), day TEXT NOT NULL, status TEXT NOT NULL CHECK(status IN ('Present','Late','Absent')), PRIMARY KEY(roll,day));
CREATE TABLE IF NOT EXISTS marks(roll TEXT REFERENCES students(roll), subject TEXT NOT NULL, internal INTEGER NOT NULL CHECK(internal BETWEEN 0 AND 40), external INTEGER NOT NULL CHECK(external BETWEEN 0 AND 60), PRIMARY KEY(roll,subject));
CREATE TABLE IF NOT EXISTS timetable(class TEXT NOT NULL, day TEXT NOT NULL CHECK(day IN ('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')), period INTEGER NOT NULL CHECK(period BETWEEN 1 AND 12), subject TEXT NOT NULL, room TEXT NOT NULL, PRIMARY KEY(class,day,period));
CREATE TABLE IF NOT EXISTS notices(id INTEGER PRIMARY KEY, title TEXT NOT NULL, body TEXT NOT NULL, published TEXT NOT NULL DEFAULT CURRENT_DATE);
CREATE TABLE IF NOT EXISTS fees(roll TEXT REFERENCES students(roll), term TEXT NOT NULL, demand INTEGER NOT NULL CHECK(demand>=0), paid INTEGER NOT NULL CHECK(paid BETWEEN 0 AND demand), PRIMARY KEY(roll,term));
