# 职业院校教师与专业管理系统

## 项目概述

这是一个功能完整的职业院校教师与专业管理系统，采用 PHP + MySQL + jQuery 技术栈开发，支持多角色权限管理。

## 技术架构

### 后端
- **语言**: PHP 7.4+
- **框架**: 原生面向对象开发
- **数据库**: MySQL 5.7+
- **服务器**: XAMPP 8.0+ (Apache + MySQL + PHP)

### 前端
- **技术**: HTML5 + CSS3 + JavaScript (jQuery)
- **布局**: 响应式后台管理布局
- **图标**: Font Awesome 6.4

### 数据库
- **字符集**: utf8mb4
- **表数量**: 22张核心业务表

## 系统角色

| 角色 | 权限说明 |
|------|----------|
| 学校管理员 | 全系统只读权限，系部管理 |
| 教师工作部管理员 | 培训、双师认定、教师管理 |
| 系部管理员 | 专业管理、人才缺口发布 |
| 专业管理员 | 课程、岗位、能力管理 |
| 课程负责人 | 知识点、题库、试卷管理 |
| 普通教师 | 个人信息、证书、培训报名、转型申请 |

## 功能模块

### 1. 登录认证
- 身份证号 + 姓名 + 验证码登录
- 登录失败锁定机制
- Session 会话管理

### 2. 系部管理
- 系部增删改查
- 负责人分配
- 状态启用/禁用

### 3. 专业管理
- 专业信息维护
- 专业审核流程
- 专业信息公示

### 4. 教师管理
- 教师信息管理
- 角色权限分配
- 批量导入导出

### 5. 培训管理
- 培训发布与公示
- 培训报名与审核
- 培训记录统计

### 6. 证书管理
- 证书上传与审核
- 证书类型统计
- 审核状态跟踪

### 7. 双师认定
- 认定规则配置
- 认定申请与审核
- 认定结果查询

### 8. 课程管理
- 课程信息维护
- 课程负责人分配
- 课程大纲管理

### 9. 知识点管理
- 知识点增删改查
- 章节分类
- 难度等级

### 10. 岗位管理
- 就业岗位维护
- 岗位能力定义
- 能力等级配置

### 11. 题库管理
- 题目录入
- 题型支持（单选/多选/判断/简答）
- 题目与能力关联

### 12. 试卷管理
- 智能组卷
- 试卷预览
- 试卷导出

### 13. 转型管理
- 转型意愿申请
- 两级审核流程
- 转型统计

### 14. 人才缺口
- 缺口信息发布
- 岗位需求管理
- 公示页面

## 数据库表结构

### 核心表
- `teachers` - 教师表
- `roles` - 角色表
- `departments` - 系部表
- `majors` - 专业表
- `trainings` - 培训表
- `training_records` - 培训记录表
- `certificates` - 证书表
- `double_teacher_cert` - 双师认定表
- `courses` - 课程表
- `knowledge_points` - 知识点表
- `jobs` - 岗位表
- `job_abilities` - 岗位能力表
- `kp_ability_map` - 知识点-能力映射表
- `question_bank` - 题库表
- `exam_papers` - 试卷表
- `paper_question_map` - 试卷题目关联表
- `teacher_transformation` - 转型意愿表
- `talent_gaps` - 人才缺口表
- `operation_logs` - 操作日志表
- `login_logs` - 登录日志表

## 快速开始

### 1. 环境要求
- XAMPP 8.0+ (Windows/Mac/Linux)
- PHP 7.4+
- MySQL 5.7+
- Apache Web Server

### 2. 安装步骤

#### Windows/Mac
1. 下载安装 XAMPP 8.0+
2. 将项目复制到 `C:\xampp\htdocs\vocational-system\`
3. 启动 XAMPP (Apache + MySQL)
4. 访问 phpMyAdmin: http://localhost/phpmyadmin
5. 导入 `sql/init_database.sql` 脚本

#### Linux
```bash
# 安装 Apache + MySQL + PHP
sudo apt install apache2 mysql-server php php-mysql

# 配置 MySQL
sudo mysql_secure_installation

# 复制项目
sudo cp -r vocational-system /var/www/html/

# 设置权限
sudo chown -R www-data:www-data /var/www/html/vocational-system

# 导入数据库
mysql -u root -p < /var/www/html/vocational-system/sql/init_database.sql
```

### 3. 配置数据库连接

编辑 `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'vocational_college_system');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
```

### 4. 访问系统

打开浏览器访问: http://localhost:5000 (或配置的端口)

### 5. 测试账号

| 角色 | 身份证号 | 姓名 | 密码 |
|------|----------|------|------|
| 学校管理员 | 110101199001011234 | 张三 | 123456 |
| 教师工作部管理员 | 110101199002022345 | 李四 | 123456 |
| 系部管理员 | 110101199003033456 | 王五 | 123456 |
| 专业管理员 | 110101199004044567 | 赵六 | 123456 |
| 课程负责人 | 110101199005055678 | 钱七 | 123456 |
| 普通教师 | 110101199006066789 | 孙八 | 123456 |

## 项目结构

```
vocational-system/
├── api/                      # API接口
│   ├── index.php            # API入口
│   └── functions/           # API函数模块
│       ├── common.php       # 公共接口(登录、验证码)
│       ├── departments.php  # 系部管理API
│       ├── teachers.php     # 教师管理API
│       ├── majors.php       # 专业管理API
│       ├── trainings.php    # 培训管理API
│       ├── certificates.php # 证书管理API
│       ├── courses.php      # 课程管理API
│       └── management.php   # 岗位、能力、题库、试卷等API
├── config/
│   └── database.php         # 数据库配置文件
├── core/                    # 核心类库
│   ├── Database.php         # 数据库操作类
│   ├── Auth.php            # 认证权限类
│   ├── Response.php        # 响应处理类
│   └── Log.php             # 日志管理类
├── views/
│   └── admin/
│       └── index.html      # 管理后台主页面
├── uploads/                # 上传文件目录
│   ├── certificates/        # 证书文件
│   └── avatars/            # 头像文件
├── sql/
│   └── init_database.sql   # 数据库初始化脚本
├── index.html             # 登录页面
└── README.md              # 项目说明文档
```

## API接口文档

### 公共接口

#### 登录
```
POST /api/login
{
  "id_card": "身份证号",
  "name": "姓名",
  "captcha": "验证码"
}
```

#### 获取当前用户
```
GET /api/current_user
```

### 系部管理

#### 获取系部列表
```
GET /api/departments?page=1&page_size=20&keyword=xxx&status=1
```

#### 添加系部
```
POST /api/departments
{
  "dept_name": "系部名称",
  "dept_code": "系部编码",
  "dept_desc": "系部简介"
}
```

### 教师管理

#### 获取教师列表
```
GET /api/teachers?page=1&page_size=20&department_id=1&role_id=6
```

#### 添加教师
```
POST /api/teachers
{
  "id_card": "身份证号",
  "name": "姓名",
  "department_id": 1,
  "role_id": 6,
  "phone": "手机号"
}
```

### 培训管理

#### 获取培训列表
```
GET /api/trainings?page=1&status=1
```

#### 培训报名
```
POST /api/trainings/apply
{
  "training_id": 1,
  "remark": "报名备注"
}
```

### 证书管理

#### 上传证书
```
POST /api/certificates
{
  "cert_name": "证书名称",
  "issuer": "颁发机构",
  "issue_time": "2024-01-01"
}
```

### 课程管理

#### 获取课程列表
```
GET /api/courses?page=1&major_id=1
```

### 题库管理

#### 获取题目列表
```
GET /api/questions?page=1&course_id=1&question_type=单选
```

### 试卷管理

#### 创建试卷
```
POST /api/papers
{
  "paper_name": "试卷名称",
  "course_id": 1,
  "total_score": 100,
  "duration": 90,
  "question_ids": [1, 2, 3],
  "question_scores": [10, 10, 10]
}
```

## 安全特性

1. **密码安全**: 密码使用 MD5 哈希存储
2. **登录锁定**: 连续3次失败锁定10分钟
3. **验证码机制**: 5分钟有效期，防止暴力破解
4. **Session管理**: 2小时超时自动登出
5. **权限控制**: 基于RBAC的细粒度权限管理
6. **操作日志**: 完整记录用户操作行为
7. **SQL注入防护**: 使用预处理语句
8. **XSS防护**: 输出时进行HTML转义

## 性能优化

1. **数据库索引**: 关键字段建立索引提升查询效率
2. **分页查询**: 大数据量采用分页减少内存占用
3. **缓存策略**: Session缓存减少数据库访问
4. **连接池**: 数据库连接复用

## 开发规范

### PHP规范
- 遵循 PSR-4 自动加载规范
- 使用命名空间组织代码
- 所有核心类使用单例模式

### 数据库规范
- 使用 utf8mb4 字符集支持表情符号
- 所有表添加创建时间和更新时间字段
- 使用外键约束保证数据完整性
- 关键字段添加索引

### 前端规范
- 使用语义化HTML标签
- CSS使用BEM命名规范
- JavaScript模块化组织

## 后期扩展

### 学生能力画像
根据考试试卷得分和知识点-能力映射，计算学生能力掌握程度，生成雷达图可视化展示。

### 数据分析
引入 ECharts 或其他图表库，实现多维度数据可视化分析。

### 移动端适配
使用 Vue/React 重构前端，支持移动端访问。

### API开放
提供 RESTful API，支持第三方系统集成。

## 许可证

本项目仅供学习交流使用，未经授权不得用于商业用途。

## 联系方式

如有问题，请联系开发团队。
