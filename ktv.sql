CREATE DATABASE ktv_system;
USE ktv_system;

-- 用户表
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(50) NOT NULL,
    create_time DATETIME DEFAULT NOW()
);

-- 点歌列表（带用户隔离）
CREATE TABLE song_list (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    track_id VARCHAR(100) NOT NULL,
    song_name VARCHAR(100) NOT NULL,
    artist VARCHAR(100) NOT NULL,
    source VARCHAR(20) DEFAULT 'netease',
    sort INT DEFAULT 0,
    create_time DATETIME DEFAULT NOW()
);

-- 系统配置表（管理员后台用）
CREATE TABLE config (
    id INT PRIMARY KEY AUTO_INCREMENT,
    db_host VARCHAR(100) DEFAULT 'localhost',
    db_user VARCHAR(100) DEFAULT 'root',
    db_pwd VARCHAR(100) DEFAULT '',
    db_name VARCHAR(100) DEFAULT 'ktv_system',
    lyric_color VARCHAR(20) DEFAULT '#ffffff',
    lyric_active_color VARCHAR(20) DEFAULT '#ff3c3c',
    lyric_size INT DEFAULT 28,
    volume INT DEFAULT 80
);

-- 初始化管理员配置
INSERT INTO config (db_host,db_user,db_pwd,db_name) VALUES ('localhost','root','','ktv_system');
-- 测试账号：user1 / 123456
INSERT INTO users (username,password) VALUES ('user1','123456'),('user2','123456');
