-- students table
CREATE TABLE students (
    regno VARCHAR(20) PRIMARY KEY,
    name VARCHAR(100),
    department VARCHAR(100),
    semester VARCHAR(10)
);

-- subjects table
CREATE TABLE subjects (
    subcode VARCHAR(10) PRIMARY KEY,
    subname VARCHAR(100)
);

-- relation table: student_subjects
CREATE TABLE student_subjects (
    regno VARCHAR(20),
    subcode VARCHAR(10),
    PRIMARY KEY (regno, subcode),
    FOREIGN KEY (regno) REFERENCES students(regno),
    FOREIGN KEY (subcode) REFERENCES subjects(subcode)
);

-- Insert 10 subjects
INSERT INTO subjects (subcode, subname) VALUES
('CS101', 'Data Structures'),
('CS102', 'OOP with Java'),
('CS103', 'Database Systems'),
('CS104', 'Web Technologies'),
('CS105', 'Operating Systems'),
('CS106', 'Computer Networks'),
('CS107', 'Software Engineering'),
('CS108', 'AI & ML'),
('CS109', 'Cloud Computing'),
('CS110', 'Cyber Security');

-- Insert 3 sample students
INSERT INTO students (regno, name, department, semester) VALUES
('MCA001', 'Aarthi R', 'MCA', '3'),
('MCA002', 'Bala M', 'MCA', '3'),
('MCA003', 'Chitra D', 'MCA', '3');

-- Assign 6 subjects per student
INSERT INTO student_subjects (regno, subcode) VALUES
-- MCA001
('MCA001', 'CS101'), ('MCA001', 'CS102'), ('MCA001', 'CS103'),
('MCA001', 'CS104'), ('MCA001', 'CS105'), ('MCA001', 'CS106'),

-- MCA002
('MCA002', 'CS101'), ('MCA002', 'CS103'), ('MCA002', 'CS105'),
('MCA002', 'CS107'), ('MCA002', 'CS108'), ('MCA002', 'CS110'),

-- MCA003
('MCA003', 'CS102'), ('MCA003', 'CS104'), ('MCA003', 'CS106'),
('MCA003', 'CS107'), ('MCA003', 'CS108'), ('MCA003', 'CS109');
