# AGENTS.md - 职业院校教师与专业管理系统

## 项目概述

**项目名称**: 职业院校教师与专业管理系统 (Vocational College Teacher & Major Management System)

**项目类型**: 职业院校数字化管理平台

**技术栈**:
- 后端: PHP 7.4+ (原生面向对象)
- 前端: HTML5 + CSS3 + JavaScript (jQuery)
- 数据库: MySQL 5.7+
- 服务器: XAMPP 8.0+ (Apache + MySQL + PHP)

**部署环境**: XAMPP 集成环境，端口 5000

## 项目结构

```
vocational-system/
├── api/                      # API接口层
│   ├── index.php            # API统一入口
│   └── functions/           # 分模块API函数
│       ├── common.php       # 公共接口(登录、验证码、当前用户)
│       ├── departments.php  # 系部管理API
│       ├── teachers.php     # 教师管理API
│       ├── majors.php      # 专业管理API
│       ├── trainings.php    # 培训管理API
│       ├── certificates.php # 证书、双师认定、转型API
│       ├── courses.php     # 课程、知识点API
│       └── management.php  # 岗位、能力、题库、试卷、仪表盘API
├── config/
│   └── database.php         # 数据库配置文件
├── core/                    # 核心类库
│   ├── Database.php        # PDO数据库操作类(单例模式)
│   ├── Auth.php            # 认证授权类(Session管理、RBAC权限)
│   ├── Response.php        # HTTP响应处理类
│   └── Log.php             # 日志管理类(操作日志、登录日志)
├── views/
│   └── admin/
│       └── index.html      # 管理后台单页应用
├── sql/
│   └── init_database.sql   # 数据库初始化脚本(22张表+测试数据)
├── uploads/                 # 上传文件目录
│   ├── certificates/       # 证书文件
│   └── avatars/            # 头像文件
├── index.html              # 登录页面
├── demo.html               # 功能演示页面(无需数据库)
├── README.md              # 项目详细文档
└── .coze                  # 部署配置文件
```

## 核心功能模块

### 1. 登录认证 (`api/functions/common.php`)
- 身份证号 + 姓名 + 验证码登录
- Session会话管理
- 登录失败锁定(3次失败锁定10分钟)
- 验证码5分钟有效期

### 2. 系部管理 (`api/functions/departments.php`)
- 系部CRUD操作
- 负责人分配
- 状态启用/禁用

### 3. 教师管理 (`api/functions/teachers.php`)
- 教师信息管理
- 角色权限分配
- 个人信息修改
- 批量导出

### 4. 专业管理 (`api/functions/majors.php`)
- 专业增删改查
- 专业审核流程
- 转型专业同步
- 专业公示

### 5. 培训管理 (`api/functions/trainings.php`)
- 培训发布、编辑、撤回
- 培训报名、审核
- 参训状态记录
- 培训统计

### 6. 证书管理 (`api/functions/certificates.php`)
- 证书上传、审核
- 证书类型统计
- 证书详情查看

### 7. 双师认定 (`api/functions/certificates.php`)
- 认定规则配置
- 认定申请、审核
- 认定结果查询

### 8. 转型管理 (`api/functions/certificates.php`)
- 转型意愿申请
- 两级审核(系部+教师工作部)
- 转型统计

### 9. 课程管理 (`api/functions/courses.php`)
- 课程CRUD
- 课程负责人分配
- 课程大纲管理

### 10. 知识点管理 (`api/functions/courses.php`)
- 知识点增删改查
- 章节分类
- 难度分级
- 知识点-能力映射

### 11. 岗位与能力管理 (`api/functions/management.php`)
- 就业岗位管理
- 岗位能力定义
- 能力等级配置

### 12. 题库管理 (`api/functions/management.php`)
- 题目录入、编辑
- 题型支持: 单选/多选/判断/简答
- 题目-能力关联
- 批量导入导出

### 13. 试卷管理 (`api/functions/management.php`)
- 智能组卷
- 试卷预览、修改
- 试卷导出

### 14. 人才缺口 (`api/functions/management.php`)
- 缺口信息发布
- 岗位需求管理
- 公示页面

### 15. 仪表盘 (`api/functions/management.php`)
- 角色化数据统计
- 待办事项展示
- 快捷入口

### 16. 统计分析 (`api/functions/management.php`)
- 多维度数据报表
- 可视化图表数据

## 数据库设计

### 核心表 (22张)

| 表名 | 说明 | 关键字段 |
|------|------|----------|
| `teachers` | 教师表 | id_card(唯一), role_id, department_id |
| `roles` | 角色表 | role_name, permissions(JSON) |
| `departments` | 系部表 | dept_code(唯一), leader_id |
| `majors` | 专业表 | major_code(唯一), dept_id, status |
| `trainings` | 培训表 | start_time, sign_deadline, max_people |
| `training_records` | 培训记录表 | training_id, teacher_id, audit_status |
| `certificates` | 证书表 | teacher_id, audit_status, file_path |
| `double_teacher_cert` | 双师认定表 | teacher_id, cert_ids, audit_status |
| `courses` | 课程表 | course_code(唯一), major_id, leader_ids |
| `knowledge_points` | 知识点表 | kp_code(唯一), course_id, difficulty |
| `jobs` | 岗位表 | job_code(唯一), major_id |
| `job_abilities` | 岗位能力表 | job_id, ability_level |
| `kp_ability_map` | 知识点-能力映射表 | kp_id, ability_id, weight |
| `question_bank` | 题库表 | kp_id, ability_id, question_type |
| `exam_papers` | 试卷表 | paper_code(唯一), course_id |
| `paper_question_map` | 试卷题目关联表 | paper_id, question_id, question_score |
| `teacher_transformation` | 转型意愿表 | teacher_id, target_major_id, dept_audit, work_dept_audit |
| `talent_gaps` | 人才缺口表 | major_id, job_name, job_count |
| `operation_logs` | 操作日志表 | user_id, action, module |
| `login_logs` | 登录日志表 | user_id, status, ip |
| `double_teacher_rules` | 双师认定规则表 | rule_name, cert_requirements(JSON) |
| `major_sync_logs` | 专业同步日志表 | major_id, sync_type |

### 角色权限映射

| 角色ID | 角色名称 | 权限范围 |
|--------|----------|----------|
| 1 | 学校管理员 | 全系统只读 |
| 2 | 教师工作部管理员 | 培训、证书、双师、教师管理 |
| 3 | 系部管理员 | 专业、人才缺口、系部转型审核 |
| 4 | 专业管理员 | 课程、岗位、能力 |
| 5 | 课程负责人 | 知识点、题库、试卷 |
| 6 | 普通教师 | 个人信息、证书、培训报名、转型申请 |

## API接口规范

### 请求格式
```
POST /api/{module}
GET  /api/{module}?page=1&page_size=20&keyword=xxx

Content-Type: application/json
```

### 响应格式
```json
// 成功响应
{
  "success": true,
  "message": "操作成功",
  "data": { ... },
  "timestamp": 1234567890
}

// 分页响应
{
  "success": true,
  "message": "获取成功",
  "data": {
    "list": [...],
    "pagination": {
      "total": 100,
      "page": 1,
      "page_size": 20,
      "total_pages": 5
    }
  }
}

// 错误响应
{
  "success": false,
  "message": "错误信息",
  "code": 400
}
```

## 代码风格指南

### PHP代码规范
- 使用驼峰命名法(camelCase)
- 类名大写开头( PascalCase )
- 常量全大写下划线分隔
- 使用单例模式管理数据库连接
- 所有SQL使用预处理语句防注入

### 前端代码规范
- HTML语义化标签
- CSS使用BEM命名或语义化类名
- JavaScript模块化组织
- 使用箭头函数和模板字符串
- 所有API调用使用fetch + async/await

## 安全注意事项

1. **SQL注入**: 所有数据库操作使用PDO预处理语句
2. **XSS**: 输出时使用htmlspecialchars转义
3. **CSRF**: 表单提交验证Session
4. **文件上传**: 限制文件类型和大小
5. **密码**: 使用MD5哈希存储(生产环境建议bcrypt)
6. **Session**: 设置超时和加密Cookie
7. **日志**: 记录所有敏感操作

## 测试数据

| 角色 | 身份证号 | 姓名 | 密码 |
|------|----------|------|------|
| 学校管理员 | 110101199001011234 | 张三 | 123456 |
| 教师工作部管理员 | 110101199002022345 | 李四 | 123456 |
| 系部管理员 | 110101199003033456 | 王五 | 123456 |
| 专业管理员 | 110101199004044567 | 赵六 | 123456 |
| 课程负责人 | 110101199005055678 | 钱七 | 123456 |
| 普通教师 | 110101199006066789 | 孙八 | 123456 |

## 快速开始

### 1. 环境要求
- XAMPP 8.0+ (Windows/Mac/Linux)
- PHP 7.4+
- MySQL 5.7+

### 2. 安装步骤
1. 安装 XAMPP
2. 复制项目到 htdocs 目录
3. 启动 Apache 和 MySQL
4. 访问 phpMyAdmin 导入 sql/init_database.sql
5. 修改 config/database.php 数据库配置
6. 访问 http://localhost/{项目目录}

### 3. 常用命令
```bash
# 启动XAMPP服务
# Windows: 双击XAMPP Control Panel, Start Apache和MySQL
# Linux: sudo systemctl start apache2 mysql

# 导入数据库
mysql -u root -p < sql/init_database.sql

# 重置测试账号密码
UPDATE teachers SET password_hash = MD5('123456');
```

## 常见问题

### Q: 登录失败，提示"验证码错误"
A: 刷新页面重新获取验证码，验证码5分钟有效期

### Q: 登录失败，提示"账号已锁定"
A: 等待10分钟后重试，或联系管理员重置

### Q: 数据库连接失败
A: 检查MySQL服务是否启动，验证config/database.php配置

### Q: 文件上传失败
A: 检查uploads目录权限，确保有写入权限

## 开发规范

### 分支管理
- main: 生产环境分支
- develop: 开发分支
- feature/*: 功能分支
- hotfix/*: 紧急修复分支

### 提交规范
```
feat: 新功能
fix: 修复bug
docs: 文档更新
style: 代码格式调整
refactor: 重构
test: 测试相关
chore: 构建/工具相关
```

## 性能优化

1. **数据库**: 关键字段建立索引
2. **查询**: 使用分页减少数据量
3. **缓存**: Session缓存减少DB访问
4. **静态资源**: 启用浏览器缓存

## 扩展计划

1. **学生能力画像**: 基于试卷得分和知识点-能力映射生成雷达图
2. **移动端适配**: 使用Vue/React重构支持移动端
3. **API开放**: 提供RESTful API供第三方集成
4. **数据导入导出**: Excel批量导入导出功能
