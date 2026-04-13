-- =========================================
-- 职业院校教师与专业管理系统 - 数据库初始化脚本
-- 数据库名: vocational_college_system
-- 字符集: utf8mb4, 排序规则: utf8mb4_unicode_ci
-- =========================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------
-- 创建数据库
-- ----------------------------
DROP DATABASE IF EXISTS `vocational_college_system`;
CREATE DATABASE `vocational_college_system` 
    DEFAULT CHARACTER SET utf8mb4 
    COLLATE utf8mb4_unicode_ci;
USE `vocational_college_system`;

-- ----------------------------
-- 1. 角色表
-- ----------------------------
DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `role_name` VARCHAR(50) NOT NULL UNIQUE COMMENT '角色名称',
    `role_desc` VARCHAR(255) DEFAULT NULL COMMENT '角色描述',
    `permissions` TEXT COMMENT '权限JSON串',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='角色表';

-- 插入默认角色
INSERT INTO `roles` VALUES 
(1, '学校管理员', '学校管理员，拥有全系统只读权限', '{"view_all": true}'),
(2, '教师工作部管理员', '教师工作部管理员，负责培训、双师认定等', '{"trainings": ["add", "edit", "delete", "audit"], "certificates": ["view", "audit"], "double_teacher": ["view", "audit"], "teachers": ["add", "edit", "view"]}'),
(3, '系部管理员', '系部管理员，负责专业管理、人才缺口发布', '{"departments": ["edit"], "majors": ["add", "edit", "view"], "talents": ["add", "edit", "view"]}'),
(4, '专业管理员', '专业管理员，负责课程、岗位、能力管理', '{"majors": ["view"], "courses": ["add", "edit", "view"], "jobs": ["add", "edit", "view"], "abilities": ["add", "edit", "view"]}'),
(5, '课程负责人', '课程负责人，负责课程细化、知识点、题库', '{"courses": ["edit"], "knowledge_points": ["add", "edit", "view"], "questions": ["add", "edit", "view"], "papers": ["add", "view"]}'),
(6, '教师', '普通教师，拥有基础权限', '{"profile": ["view", "edit"], "certificates": ["add", "view"], "trainings": ["view", "apply"], "transformation": ["view", "apply"]}');

-- ----------------------------
-- 2. 系部表
-- ----------------------------
DROP TABLE IF EXISTS `departments`;
CREATE TABLE `departments` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `dept_code` VARCHAR(20) NOT NULL UNIQUE COMMENT '系部编码',
    `dept_name` VARCHAR(100) NOT NULL COMMENT '系部名称',
    `dept_desc` TEXT COMMENT '系部简介',
    `leader_id` INT(11) DEFAULT NULL COMMENT '负责人ID',
    `status` TINYINT(1) DEFAULT 1 COMMENT '状态(1-启用,0-禁用)',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `update_time` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    KEY `idx_leader` (`leader_id`),
    KEY `idx_code` (`dept_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系部表';

-- ----------------------------
-- 3. 教师表
-- ----------------------------
DROP TABLE IF EXISTS `teachers`;
CREATE TABLE `teachers` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `id_card` VARCHAR(18) NOT NULL UNIQUE COMMENT '身份证号(唯一)',
    `name` VARCHAR(50) NOT NULL COMMENT '姓名',
    `phone` VARCHAR(11) DEFAULT NULL COMMENT '手机号',
    `email` VARCHAR(100) DEFAULT NULL COMMENT '邮箱',
    `title` VARCHAR(50) DEFAULT NULL COMMENT '职称',
    `teaching_age` INT(3) DEFAULT NULL COMMENT '教龄',
    `department_id` INT(11) DEFAULT NULL COMMENT '所属系部ID',
    `role_id` INT(11) DEFAULT 6 COMMENT '角色ID',
    `status` TINYINT(1) DEFAULT 1 COMMENT '账号状态(1-启用,0-禁用)',
    `password_hash` VARCHAR(255) DEFAULT NULL COMMENT '密码哈希',
    `login_fail_count` INT(3) DEFAULT 0 COMMENT '连续登录失败次数',
    `lock_until` DATETIME DEFAULT NULL COMMENT '锁定截止时间',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `update_time` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    KEY `idx_id_card` (`id_card`),
    KEY `idx_department` (`department_id`),
    KEY `idx_role` (`role_id`),
    CONSTRAINT `fk_teacher_dept` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_teacher_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='教师表';

-- ----------------------------
-- 4. 专业表
-- ----------------------------
DROP TABLE IF EXISTS `majors`;
CREATE TABLE `majors` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `major_code` VARCHAR(20) NOT NULL UNIQUE COMMENT '专业编码',
    `major_name` VARCHAR(100) NOT NULL COMMENT '专业名称',
    `major_direction` VARCHAR(255) DEFAULT NULL COMMENT '专业方向',
    `training_target` TEXT COMMENT '培养目标',
    `core_courses` TEXT COMMENT '核心课程',
    `dept_id` INT(11) NOT NULL COMMENT '所属系部ID',
    `leader_id` INT(11) DEFAULT NULL COMMENT '专业管理员ID',
    `status` TINYINT(1) DEFAULT 0 COMMENT '状态(0-待审核,1-已公示,2-禁用)',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `update_time` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    KEY `idx_code` (`major_code`),
    KEY `idx_dept` (`dept_id`),
    CONSTRAINT `fk_major_dept` FOREIGN KEY (`dept_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_major_leader` FOREIGN KEY (`leader_id`) REFERENCES `teachers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='专业表';

-- ----------------------------
-- 5. 培训表
-- ----------------------------
DROP TABLE IF EXISTS `trainings`;
CREATE TABLE `trainings` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `training_name` VARCHAR(255) NOT NULL COMMENT '培训名称',
    `content` TEXT COMMENT '培训内容',
    `location` VARCHAR(255) DEFAULT NULL COMMENT '培训地点',
    `start_time` DATETIME NOT NULL COMMENT '培训开始时间',
    `end_time` DATETIME NOT NULL COMMENT '培训结束时间',
    `sign_deadline` DATETIME NOT NULL COMMENT '报名截止时间',
    `max_people` INT(11) NOT NULL DEFAULT 50 COMMENT '参训人数上限',
    `type` VARCHAR(50) DEFAULT NULL COMMENT '培训类型',
    `status` TINYINT(1) DEFAULT 1 COMMENT '状态(1-公示中,2-已结束,3-已撤回)',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    PRIMARY KEY (`id`),
    KEY `idx_status` (`status`),
    KEY `idx_deadline` (`sign_deadline`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='培训表';

-- ----------------------------
-- 6. 培训报名记录表
-- ----------------------------
DROP TABLE IF EXISTS `training_records`;
CREATE TABLE `training_records` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `training_id` INT(11) NOT NULL COMMENT '培训ID',
    `teacher_id` INT(11) NOT NULL COMMENT '教师ID',
    `remark` VARCHAR(255) DEFAULT NULL COMMENT '报名备注',
    `apply_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '报名时间',
    `audit_status` TINYINT(1) DEFAULT 0 COMMENT '审核状态(0-待审核,1-通过,2-驳回)',
    `audit_remark` VARCHAR(255) DEFAULT NULL COMMENT '审核意见',
    `audit_time` DATETIME DEFAULT NULL COMMENT '审核时间',
    `attend_status` TINYINT(1) DEFAULT 0 COMMENT '参训状态(0-未参训,1-已参训)',
    `score` INT(3) DEFAULT NULL COMMENT '培训成绩',
    PRIMARY KEY (`id`),
    KEY `idx_training` (`training_id`),
    KEY `idx_teacher` (`teacher_id`),
    KEY `idx_audit` (`audit_status`),
    CONSTRAINT `fk_record_training` FOREIGN KEY (`training_id`) REFERENCES `trainings` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_record_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='培训报名记录表';

-- ----------------------------
-- 7. 证书表
-- ----------------------------
DROP TABLE IF EXISTS `certificates`;
CREATE TABLE `certificates` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `teacher_id` INT(11) NOT NULL COMMENT '教师ID',
    `cert_name` VARCHAR(255) NOT NULL COMMENT '证书名称',
    `issuer` VARCHAR(255) DEFAULT NULL COMMENT '颁发机构',
    `issue_time` DATE DEFAULT NULL COMMENT '颁发时间',
    `file_path` VARCHAR(255) DEFAULT NULL COMMENT '证书文件路径',
    `audit_status` TINYINT(1) DEFAULT 0 COMMENT '审核状态(0-待审核,1-通过,2-驳回)',
    `audit_remark` VARCHAR(255) DEFAULT NULL COMMENT '审核意见',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    PRIMARY KEY (`id`),
    KEY `idx_teacher` (`teacher_id`),
    KEY `idx_audit` (`audit_status`),
    CONSTRAINT `fk_cert_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='证书表';

-- ----------------------------
-- 8. 双师认定表
-- ----------------------------
DROP TABLE IF EXISTS `double_teacher_cert`;
CREATE TABLE `double_teacher_cert` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `teacher_id` INT(11) NOT NULL COMMENT '教师ID',
    `cert_ids` VARCHAR(255) NOT NULL COMMENT '认定依据证书ID(逗号分隔)',
    `level` VARCHAR(50) DEFAULT NULL COMMENT '认定等级',
    `audit_status` TINYINT(1) DEFAULT 0 COMMENT '审核状态(0-待审核,1-通过,2-驳回)',
    `audit_remark` VARCHAR(255) DEFAULT NULL COMMENT '审核意见',
    `cert_time` DATE DEFAULT NULL COMMENT '认定时间',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    PRIMARY KEY (`id`),
    KEY `idx_teacher` (`teacher_id`),
    KEY `idx_audit` (`audit_status`),
    CONSTRAINT `fk_dt_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='双师认定表';

-- ----------------------------
-- 9. 课程表
-- ----------------------------
DROP TABLE IF EXISTS `courses`;
CREATE TABLE `courses` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `course_code` VARCHAR(20) NOT NULL UNIQUE COMMENT '课程编码',
    `course_name` VARCHAR(255) NOT NULL COMMENT '课程名称',
    `course_type` VARCHAR(50) DEFAULT NULL COMMENT '课程类型(理论/实践)',
    `credit` FLOAT(2,1) DEFAULT NULL COMMENT '学分',
    `major_id` INT(11) NOT NULL COMMENT '所属专业ID',
    `leader_ids` VARCHAR(255) DEFAULT NULL COMMENT '课程负责人ID(逗号分隔)',
    `outline` TEXT COMMENT '课程大纲',
    `status` TINYINT(1) DEFAULT 1 COMMENT '状态(1-启用,0-禁用)',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `update_time` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    KEY `idx_code` (`course_code`),
    KEY `idx_major` (`major_id`),
    CONSTRAINT `fk_course_major` FOREIGN KEY (`major_id`) REFERENCES `majors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='课程表';

-- ----------------------------
-- 10. 知识点表
-- ----------------------------
DROP TABLE IF EXISTS `knowledge_points`;
CREATE TABLE `knowledge_points` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `kp_code` VARCHAR(20) NOT NULL UNIQUE COMMENT '知识点编码',
    `kp_name` VARCHAR(255) NOT NULL COMMENT '知识点名称',
    `kp_desc` TEXT COMMENT '知识点描述',
    `course_id` INT(11) NOT NULL COMMENT '所属课程ID',
    `chapter` VARCHAR(100) DEFAULT NULL COMMENT '所属章节',
    `difficulty` TINYINT(1) DEFAULT 1 COMMENT '难度(1-初级,2-中级,3-高级)',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    PRIMARY KEY (`id`),
    KEY `idx_code` (`kp_code`),
    KEY `idx_course` (`course_id`),
    CONSTRAINT `fk_kp_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='知识点表';

-- ----------------------------
-- 11. 岗位表
-- ----------------------------
DROP TABLE IF EXISTS `jobs`;
CREATE TABLE `jobs` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `job_code` VARCHAR(20) NOT NULL UNIQUE COMMENT '岗位编码',
    `job_name` VARCHAR(255) NOT NULL COMMENT '岗位名称',
    `job_type` VARCHAR(50) DEFAULT NULL COMMENT '岗位类别',
    `responsibility` TEXT COMMENT '岗位职责',
    `salary_range` VARCHAR(100) DEFAULT NULL COMMENT '薪资范围',
    `major_id` INT(11) NOT NULL COMMENT '对应专业ID',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    PRIMARY KEY (`id`),
    KEY `idx_code` (`job_code`),
    KEY `idx_major` (`major_id`),
    CONSTRAINT `fk_job_major` FOREIGN KEY (`major_id`) REFERENCES `majors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='岗位表';

-- ----------------------------
-- 12. 岗位能力表
-- ----------------------------
DROP TABLE IF EXISTS `job_abilities`;
CREATE TABLE `job_abilities` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `job_id` INT(11) NOT NULL COMMENT '岗位ID',
    `ability_name` VARCHAR(255) NOT NULL COMMENT '能力名称',
    `ability_level` VARCHAR(50) DEFAULT NULL COMMENT '能力等级',
    `ability_desc` TEXT COMMENT '能力描述',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    PRIMARY KEY (`id`),
    KEY `idx_job` (`job_id`),
    CONSTRAINT `fk_ability_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='岗位能力表';

-- ----------------------------
-- 13. 知识点-能力映射表
-- ----------------------------
DROP TABLE IF EXISTS `kp_ability_map`;
CREATE TABLE `kp_ability_map` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `kp_id` INT(11) NOT NULL COMMENT '知识点ID',
    `ability_id` INT(11) NOT NULL COMMENT '能力ID',
    `weight` FLOAT(5,2) NOT NULL DEFAULT 0 COMMENT '映射权重(0-100)',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    PRIMARY KEY (`id`),
    KEY `idx_kp` (`kp_id`),
    KEY `idx_ability` (`ability_id`),
    UNIQUE KEY `uk_kp_ability` (`kp_id`, `ability_id`),
    CONSTRAINT `fk_map_kp` FOREIGN KEY (`kp_id`) REFERENCES `knowledge_points` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_map_ability` FOREIGN KEY (`ability_id`) REFERENCES `job_abilities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='知识点-能力映射表';

-- ----------------------------
-- 14. 题库表
-- ----------------------------
DROP TABLE IF EXISTS `question_bank`;
CREATE TABLE `question_bank` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `question` TEXT NOT NULL COMMENT '题干',
    `question_type` VARCHAR(50) NOT NULL COMMENT '题型(单选/多选/判断/简答)',
    `options` TEXT COMMENT '选项JSON(用于选择题)',
    `answer` TEXT COMMENT '答案',
    `score` INT(3) NOT NULL DEFAULT 5 COMMENT '分值',
    `difficulty` TINYINT(1) DEFAULT 1 COMMENT '难度(1-易,2-中,3-难)',
    `kp_id` INT(11) DEFAULT NULL COMMENT '所属知识点ID',
    `ability_id` INT(11) DEFAULT NULL COMMENT '对应能力ID',
    `ability_weight` FLOAT(5,2) DEFAULT NULL COMMENT '能力权重',
    `status` TINYINT(1) DEFAULT 1 COMMENT '状态(1-启用,0-禁用)',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    PRIMARY KEY (`id`),
    KEY `idx_kp` (`kp_id`),
    KEY `idx_ability` (`ability_id`),
    KEY `idx_type` (`question_type`),
    CONSTRAINT `fk_q_kp` FOREIGN KEY (`kp_id`) REFERENCES `knowledge_points` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_q_ability` FOREIGN KEY (`ability_id`) REFERENCES `job_abilities` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='题库表';

-- ----------------------------
-- 15. 试卷表
-- ----------------------------
DROP TABLE IF EXISTS `exam_papers`;
CREATE TABLE `exam_papers` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `paper_name` VARCHAR(255) NOT NULL COMMENT '试卷名称',
    `paper_code` VARCHAR(50) DEFAULT NULL COMMENT '试卷编号',
    `course_id` INT(11) NOT NULL COMMENT '适用课程ID',
    `total_score` INT(3) NOT NULL DEFAULT 100 COMMENT '总分',
    `duration` INT(11) NOT NULL DEFAULT 90 COMMENT '考试时长(分钟)',
    `creator_id` INT(11) NOT NULL COMMENT '组卷人ID',
    `status` TINYINT(1) DEFAULT 1 COMMENT '状态(1-启用,0-禁用)',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    PRIMARY KEY (`id`),
    KEY `idx_code` (`paper_code`),
    KEY `idx_course` (`course_id`),
    KEY `idx_creator` (`creator_id`),
    CONSTRAINT `fk_paper_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_paper_creator` FOREIGN KEY (`creator_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='试卷表';

-- ----------------------------
-- 16. 试卷题目关联表
-- ----------------------------
DROP TABLE IF EXISTS `paper_question_map`;
CREATE TABLE `paper_question_map` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `paper_id` INT(11) NOT NULL COMMENT '试卷ID',
    `question_id` INT(11) NOT NULL COMMENT '题目ID',
    `question_score` INT(3) NOT NULL COMMENT '题目在试卷中的分值',
    `sort_order` INT(3) DEFAULT 0 COMMENT '题目顺序',
    PRIMARY KEY (`id`),
    KEY `idx_paper` (`paper_id`),
    KEY `idx_question` (`question_id`),
    UNIQUE KEY `uk_paper_question` (`paper_id`, `question_id`),
    CONSTRAINT `fk_pq_paper` FOREIGN KEY (`paper_id`) REFERENCES `exam_papers` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pq_question` FOREIGN KEY (`question_id`) REFERENCES `question_bank` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='试卷题目关联表';

-- ----------------------------
-- 17. 教师转型意愿表
-- ----------------------------
DROP TABLE IF EXISTS `teacher_transformation`;
CREATE TABLE `teacher_transformation` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `teacher_id` INT(11) NOT NULL COMMENT '教师ID',
    `target_major_id` INT(11) NOT NULL COMMENT '意向专业ID',
    `reason` TEXT COMMENT '转型原因',
    `expect_time` DATE DEFAULT NULL COMMENT '预期完成时间',
    `need_training` TINYINT(1) DEFAULT 0 COMMENT '是否需要培训(1-是,0-否)',
    `dept_audit` TINYINT(1) DEFAULT 0 COMMENT '系部审核状态(0-待审核,1-通过,2-驳回)',
    `dept_remark` VARCHAR(255) DEFAULT NULL COMMENT '系部审核意见',
    `dept_audit_time` DATETIME DEFAULT NULL COMMENT '系部审核时间',
    `dept_auditor_id` INT(11) DEFAULT NULL COMMENT '系部审核人ID',
    `work_dept_audit` TINYINT(1) DEFAULT 0 COMMENT '教师工作部审核状态(0-待审核,1-通过,2-驳回)',
    `work_dept_remark` VARCHAR(255) DEFAULT NULL COMMENT '教师工作部审核意见',
    `work_dept_audit_time` DATETIME DEFAULT NULL COMMENT '教师工作部审核时间',
    `work_dept_auditor_id` INT(11) DEFAULT NULL COMMENT '教师工作部审核人ID',
    `status` TINYINT(1) DEFAULT 1 COMMENT '状态(1-进行中,0-已结束)',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    PRIMARY KEY (`id`),
    KEY `idx_teacher` (`teacher_id`),
    KEY `idx_major` (`target_major_id`),
    KEY `idx_dept_audit` (`dept_audit`),
    KEY `idx_work_audit` (`work_dept_audit`),
    CONSTRAINT `fk_trans_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_trans_major` FOREIGN KEY (`target_major_id`) REFERENCES `majors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='教师转型意愿表';

-- ----------------------------
-- 18. 人才缺口表
-- ----------------------------
DROP TABLE IF EXISTS `talent_gaps`;
CREATE TABLE `talent_gaps` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `major_id` INT(11) NOT NULL COMMENT '专业ID',
    `job_name` VARCHAR(255) NOT NULL COMMENT '缺口岗位',
    `job_count` INT(11) NOT NULL DEFAULT 1 COMMENT '缺口人数',
    `demand_time` DATE DEFAULT NULL COMMENT '需求时间',
    `requirements` TEXT COMMENT '岗位要求',
    `status` TINYINT(1) DEFAULT 1 COMMENT '状态(1-公示中,0-已下架)',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `update_time` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    KEY `idx_major` (`major_id`),
    KEY `idx_status` (`status`),
    CONSTRAINT `fk_gap_major` FOREIGN KEY (`major_id`) REFERENCES `majors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='人才缺口表';

-- ----------------------------
-- 19. 操作日志表
-- ----------------------------
DROP TABLE IF EXISTS `operation_logs`;
CREATE TABLE `operation_logs` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `user_id` INT(11) NOT NULL COMMENT '用户ID',
    `username` VARCHAR(50) DEFAULT NULL COMMENT '用户名',
    `action` VARCHAR(100) NOT NULL COMMENT '操作类型',
    `module` VARCHAR(50) DEFAULT NULL COMMENT '模块',
    `detail` TEXT COMMENT '操作详情',
    `ip` VARCHAR(50) DEFAULT NULL COMMENT 'IP地址',
    `user_agent` VARCHAR(255) DEFAULT NULL COMMENT '浏览器信息',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '操作时间',
    PRIMARY KEY (`id`),
    KEY `idx_user` (`user_id`),
    KEY `idx_action` (`action`),
    KEY `idx_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='操作日志表';

-- ----------------------------
-- 20. 登录日志表
-- ----------------------------
DROP TABLE IF EXISTS `login_logs`;
CREATE TABLE `login_logs` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `user_id` INT(11) DEFAULT NULL COMMENT '用户ID',
    `id_card` VARCHAR(18) DEFAULT NULL COMMENT '登录账号(身份证)',
    `username` VARCHAR(50) DEFAULT NULL COMMENT '用户姓名',
    `status` TINYINT(1) NOT NULL COMMENT '登录状态(1-成功,0-失败)',
    `fail_reason` VARCHAR(255) DEFAULT NULL COMMENT '失败原因',
    `ip` VARCHAR(50) DEFAULT NULL COMMENT 'IP地址',
    `user_agent` VARCHAR(255) DEFAULT NULL COMMENT '浏览器信息',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '登录时间',
    PRIMARY KEY (`id`),
    KEY `idx_user` (`user_id`),
    KEY `idx_time` (`create_time`),
    KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='登录日志表';

-- ----------------------------
-- 21. 双师认定规则表
-- ----------------------------
DROP TABLE IF EXISTS `double_teacher_rules`;
CREATE TABLE `double_teacher_rules` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `rule_name` VARCHAR(255) NOT NULL COMMENT '规则名称',
    `rule_desc` TEXT COMMENT '规则描述',
    `cert_requirements` TEXT COMMENT '证书要求JSON',
    `year` INT(4) DEFAULT NULL COMMENT '适用年份',
    `status` TINYINT(1) DEFAULT 1 COMMENT '状态(1-启用,0-停用)',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='双师认定规则表';

-- ----------------------------
-- 22. 专业同步日志表
-- ----------------------------
DROP TABLE IF EXISTS `major_sync_logs`;
CREATE TABLE `major_sync_logs` (
    `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `sync_type` VARCHAR(50) NOT NULL COMMENT '同步类型(add/update/delete)',
    `major_id` INT(11) NOT NULL COMMENT '专业ID',
    `major_name` VARCHAR(255) DEFAULT NULL COMMENT '专业名称',
    `operator_id` INT(11) NOT NULL COMMENT '操作人ID',
    `operator_name` VARCHAR(50) DEFAULT NULL COMMENT '操作人姓名',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '同步时间',
    PRIMARY KEY (`id`),
    KEY `idx_major` (`major_id`),
    KEY `idx_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='专业同步日志表';

-- ----------------------------
-- 初始化测试数据
-- ----------------------------

-- 添加测试系部
INSERT INTO `departments` VALUES 
(1, 'D001', '信息工程系', '负责计算机、信息技术相关专业建设', NULL, 1, NOW(), NOW()),
(2, 'D002', '机电工程系', '负责机械、电气相关专业建设', NULL, 1, NOW(), NOW()),
(3, 'D003', '经济管理系', '负责经济管理类专业建设', NULL, 1, NOW(), NOW());

-- 添加测试教师 (密码均为 123456 的MD5值)
INSERT INTO `teachers` VALUES 
(1, '110101199001011234', '张三', '13800138001', 'zhangsan@edu.cn', '教授', 15, 1, 1, 1, 'e10adc3949ba59abbe56e057f20f883e', 0, NULL, NOW(), NOW()),
(2, '110101199002022345', '李四', '13800138002', 'lisi@edu.cn', '副教授', 10, 1, 2, 1, 'e10adc3949ba59abbe56e057f20f883e', 0, NULL, NOW(), NOW()),
(3, '110101199003033456', '王五', '13800138003', 'wangwu@edu.cn', '讲师', 8, 2, 3, 1, 'e10adc3949ba59abbe56e057f20f883e', 0, NULL, NOW(), NOW()),
(4, '110101199004044567', '赵六', '13800138004', 'zhaoliu@edu.cn', '讲师', 6, 1, 4, 1, 'e10adc3949ba59abbe56e057f20f883e', 0, NULL, NOW(), NOW()),
(5, '110101199005055678', '钱七', '13800138005', 'qianqi@edu.cn', '助教', 3, 2, 5, 1, 'e10adc3949ba59abbe56e057f20f883e', 0, NULL, NOW(), NOW()),
(6, '110101199006066789', '孙八', '13800138006', 'sunba@edu.cn', '讲师', 5, 3, 6, 1, 'e10adc3949ba59abbe56e057f20f883e', 0, NULL, NOW(), NOW());

-- 更新系部负责人
UPDATE `departments` SET `leader_id` = 1 WHERE `id` = 1;
UPDATE `departments` SET `leader_id` = 3 WHERE `id` = 2;
UPDATE `departments` SET `leader_id` = 6 WHERE `id` = 3;

-- 添加测试专业
INSERT INTO `majors` VALUES 
(1, 'M00101', '计算机应用技术', '软件开发方向', '培养掌握软件开发技能的专业人才', '程序设计基础、数据结构、数据库原理', 1, 4, 1, NOW(), NOW()),
(2, 'M00102', '计算机网络技术', '网络工程方向', '培养网络规划、建设、管理人才', '网络基础、路由交换、网络安全', 1, 4, 1, NOW(), NOW()),
(3, 'M00201', '机电一体化技术', '智能制造方向', '培养机电设备操作与维护人才', '机械制图、电工电子技术、PLC编程', 2, 5, 1, NOW(), NOW()),
(4, 'M00301', '会计', '企业会计方向', '培养会计核算与财务管理人才', '基础会计、财务会计、成本会计', 3, 6, 1, NOW(), NOW());

-- 添加测试培训
INSERT INTO `trainings` VALUES 
(1, '教师信息化教学能力提升培训', '提升教师信息技术应用能力', '行政楼302', '2024-03-15 09:00:00', '2024-03-17 17:00:00', '2024-03-10 23:59:59', 50, '教学能力', 1, NOW()),
(2, '双师型教师认定标准解读', '解读双师认定政策与标准', '学术报告厅', '2024-04-01 14:00:00', '2024-04-01 18:00:00', '2024-03-28 23:59:59', 100, '双师认定', 1, NOW());

-- 添加测试课程
INSERT INTO `courses` VALUES 
(1, 'C0010101', 'Java程序设计', '理论+实践', 4.0, 1, '4', 'Java语言基础、面向对象编程', 1, NOW(), NOW()),
(2, 'C0010102', '数据库原理与应用', '理论+实践', 3.5, 1, '4', 'SQL语言、数据库设计', 1, NOW(), NOW()),
(3, 'C0010201', '计算机网络基础', '理论', 3.0, 2, '4', '网络协议、网络设备', 1, NOW(), NOW());

-- 添加测试知识点
INSERT INTO `knowledge_points` VALUES 
(1, 'KP0010101', 'Java基本语法', 'Java语言的基本语法规则', 1, '第一章 Java基础', 1, NOW()),
(2, 'KP0010102', '面向对象编程', '类、对象、继承、多态', 1, '第二章 面向对象', 2, NOW()),
(3, 'KP0010103', '异常处理', 'try-catch-finally异常处理机制', 1, '第三章 异常处理', 2, NOW());

-- 添加测试岗位
INSERT INTO `jobs` VALUES 
(1, 'J00101', 'Java开发工程师', '技术类', '负责Java项目开发', '8000-15000', 1, NOW()),
(2, 'J00102', '数据库管理员', '技术类', '数据库管理与优化', '9000-18000', 1, NOW());

-- 添加测试岗位能力
INSERT INTO `job_abilities` VALUES 
(1, 1, 'Java编码能力', '初级', '掌握Java基本语法'),
(2, 1, '面向对象设计', '中级', '理解OOP原则'),
(3, 1, '数据库操作', '初级', 'SQL编写能力'),
(4, 2, '数据库管理', '中级', '数据库维护能力'),
(5, 2, 'SQL优化', '高级', 'SQL性能调优');

-- 添加知识点-能力映射
INSERT INTO `kp_ability_map` VALUES 
(1, 1, 1, 80.00, NOW()),
(2, 1, 2, 20.00, NOW()),
(3, 2, 2, 100.00, NOW()),
(4, 3, 1, 30.00, NOW()),
(5, 3, 2, 70.00, NOW());

-- 添加双师认定规则
INSERT INTO `double_teacher_rules` VALUES 
(1, '标准一', '教师资格证+职业技能等级证书(四级及以上)', '{"教师资格证":1, "职业技能等级证书":4}', 2024, 1, NOW()),
(2, '标准二', '教师资格证+行业执业资格证书', '{"教师资格证":1, "行业执业资格":1}', 2024, 1, NOW());

SET FOREIGN_KEY_CHECKS = 1;
