-- ============================================
-- 留言板系统 - 数据库建表语句
-- 适用于 MySQL 5.7+ / 8.0+
-- ============================================

CREATE DATABASE IF NOT EXISTS `db`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `db`;

-- -------------------------------------------
-- comments 留言表
-- -------------------------------------------
DROP TABLE IF EXISTS `comments`;
CREATE TABLE `comments` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id`  INT UNSIGNED DEFAULT NULL       COMMENT '父留言 ID（回复时使用）',
  `username`   VARCHAR(50)  NOT NULL DEFAULT '匿名用户' COMMENT '用户昵称',
  `content`    TEXT         NOT NULL            COMMENT '留言内容',
  `image_path` VARCHAR(255) DEFAULT NULL        COMMENT '附带图片路径',
  `ip_address` VARCHAR(45)  DEFAULT NULL        COMMENT '提交者 IP（支持 IPv6）',
  `like_count` INT UNSIGNED DEFAULT 0           COMMENT '点赞数',
  `is_pinned`  TINYINT      DEFAULT 0           COMMENT '是否置顶 0=否 1=是',
  `is_edited`  TINYINT      DEFAULT 0           COMMENT '是否编辑过 0=否 1=是',
  `status`     TINYINT      DEFAULT 1           COMMENT '1=正常 0=隐藏 -1=已删除',
  `created_at` DATETIME     DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` DATETIME     DEFAULT NULL        COMMENT '最后修改时间',
  PRIMARY KEY (`id`),
  INDEX `idx_parent` (`parent_id`),
  INDEX `idx_status` (`status`),
  INDEX `idx_created_at` (`created_at`),
  INDEX `idx_pinned` (`is_pinned`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------
-- notifications 通知表
-- -------------------------------------------
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type`          VARCHAR(20)  NOT NULL         COMMENT 'reply / like',
  `from_user`     VARCHAR(50)  DEFAULT '匿名用户' COMMENT '触发者昵称',
  `comment_id`    INT UNSIGNED NOT NULL         COMMENT '关联留言 ID',
  `target_id`     INT UNSIGNED DEFAULT NULL     COMMENT '被回复/被赞的留言 ID',
  `content`       VARCHAR(200) DEFAULT NULL     COMMENT '通知摘要',
  `is_read`       TINYINT      DEFAULT 0        COMMENT '0=未读 1=已读',
  `created_at`    DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_read` (`is_read`),
  INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------
-- admins 管理员表
-- -------------------------------------------
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`   VARCHAR(50)  NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL COMMENT 'password_hash 哈希值',
  `created_at` DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------
-- comment_likes 点赞记录表（防刷用）
-- -------------------------------------------
DROP TABLE IF EXISTS `comment_likes`;
CREATE TABLE `comment_likes` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `comment_id` INT UNSIGNED NOT NULL,
  `ip_address` VARCHAR(45)  NOT NULL,
  `created_at` DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_comment_ip` (`comment_id`, `ip_address`),
  INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 默认管理员 admin / admin123（密码哈希）
INSERT INTO `admins` (`username`, `password`) VALUES
  ('admin', '$2y$10$YF1J4qKjGxrVqDqbGZJxjuFhMbVYqHkHJqYJx5d5d5d5d5d5d5d5u');
