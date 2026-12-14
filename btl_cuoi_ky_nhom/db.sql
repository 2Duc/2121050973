-- 1. BẢNG USERS (Bảng gốc, không phụ thuộc vào bảng nào)
CREATE TABLE users (
    id int AUTO_INCREMENT PRIMARY KEY,
    username varchar(50) UNIQUE NOT NULL,
    password varchar(255) NOT NULL,
    full_name varchar(100) NOT NULL,
    email varchar(100) UNIQUE NOT NULL,
    avatar varchar(255) NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at datetime DEFAULT CURRENT_TIMESTAMP
);

-- 2. BẢNG PROJECTS (Liên kết tới users)
CREATE TABLE projects (
    id int AUTO_INCREMENT PRIMARY KEY,
    name varchar(50) NOT NULL,
    description text,
    owner_id int NOT NULL,
    status ENUM('active', 'archived') NOT NULL DEFAULT 'active',
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    updated_at datetime ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_projects_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
);

-- 3. BẢNG PROJECT_MEMBERS (Liên kết tới projects và users)
CREATE TABLE project_members (
    id int AUTO_INCREMENT PRIMARY KEY,
    project_id int NOT NULL,
    user_id int NOT NULL,
    role ENUM('owner', 'manager', 'member') DEFAULT 'member',
    joined_at datetime DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pm_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT uq_project_user UNIQUE (project_id, user_id)
);

-- 4. BẢNG TASKS (Liên kết tới projects và users)
CREATE TABLE tasks (
    id int AUTO_INCREMENT PRIMARY KEY,
    project_id int NOT NULL,
    title varchar(200) NOT NULL,
    description text,
    assignee_id int NULL, -- Theo thiết kế ghi là NULL
    creator_id int NOT NULL,
    status ENUM('todo', 'in_progress', 'review', 'done') DEFAULT 'todo',
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    deadline DATE NULL, -- Sửa thành DATE theo đúng thiết kế
    position int DEFAULT 0,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    updated_at datetime ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_tasks_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_tasks_assignee FOREIGN KEY (assignee_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_tasks_creator FOREIGN KEY (creator_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
);

-- 5. BẢNG TASK_STATUS_HISTORY (Liên kết tới tasks và users)
CREATE TABLE task_status_history (
    id int AUTO_INCREMENT PRIMARY KEY,
    task_id int NOT NULL,
    changed_by int NOT NULL,
    old_status ENUM('todo', 'in_progress', 'review', 'done') NULL,
    new_status ENUM('todo', 'in_progress', 'review', 'done') NOT NULL,
    changed_at datetime DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tsh_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_tsh_user FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
);

-- 6. BẢNG COMMENTS (Liên kết tới tasks và users)
CREATE TABLE comments (
    id int AUTO_INCREMENT PRIMARY KEY,
    task_id int NOT NULL,
    user_id int NOT NULL,
    content text NOT NULL,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    updated_at datetime ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_comments_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
);

-- 7. BẢNG NOTIFICATIONS (Liên kết tới users)
CREATE TABLE notifications (
    id int AUTO_INCREMENT PRIMARY KEY,
    user_id int NOT NULL,
    title varchar(200) NOT NULL,
    type varchar(50) NOT NULL,
    message varchar(255) NOT NULL,
    link varchar(255) NULL,
    is_read tinyint(1) DEFAULT 0,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
);

-- 8. BẢNG ACTIVITY_LOGS (Liên kết tới users, projects, tasks)
CREATE TABLE activity_logs (
    id int AUTO_INCREMENT PRIMARY KEY,
    user_id int NOT NULL,
    project_id int NULL,
    task_id int NULL,
    action varchar(50) NOT NULL,
    description varchar(255) NULL,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_logs_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_logs_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE SET NULL ON UPDATE CASCADE
);