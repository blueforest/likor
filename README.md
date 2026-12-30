# likor 落地页维护说明

这是一个经典 PHP 主题。需要 WordPress 6.4+、PHP 7.4+（DOM、可处理 WebP 的图片扩展）和支持 Blocks、Repeater、Options Page 的 ACF Pro。主题运行不依赖 Node。部署时包含 `acf-json/`、构建产物及 JS，不需要部署 `node_modules/`。媒体与文章、页面、设置保存在 WordPress，不在主题包内。

## 网站后台

1. 在「网站设置」维护标志、地址、邮箱、电话、WhatsApp、社交媒体、导航链接、页脚、详情公共说明、询盘通知邮箱和成功页。联系方式留空不显示。WhatsApp 使用带国际区号的号码；平台图标、产品和区块图片的替代文本在媒体库编辑。管理员可上传 512 KB 以内的静态 SVG；只保留基本几何图形、路径、文字说明和安全绘制属性，复杂图形请先转路径。原站只给了 WhatsApp 和邮箱，未推断额外的电话、版权或社交账号。
2. 在「电机产品 → 添加电机」用标题填写型号，每个 KV 版本新建一条记录。主图、KV、电池、螺旋桨、重量、最大拉力、电调必填。KV、g、gf 只填数字，拉力展示为 gf ÷ 1000、保留两位小数。电池规格直接输入，例如 `6S`、`8S` 或 `12S`。其他参数按名称对齐，名称保持一致；视频填 YouTube Shorts、watch 或 youtu.be 链接，PDF 可留空。卡片图片说明和弹窗备注分开保存。
3. 产品列表按标题搜索、按分类筛选，点击 KV、重量、拉力列数值排序。「产品分类」维护层级分类。只有已发布且无密码的产品展示；草稿和回收站产品隐藏。无公开详情或产品归档。
4. 在「页面」编辑静态首页。在区块插入器中选择 **LIKOR 落地页**，可单独添加、拖动、复制或删除。每个区块可选白色或暖灰；标题换行使用回车，高亮文字附在标题末尾。功能按钮的文案、链接和新窗口设置在 Link 字段中配置。修改区块 HTML 锚点后需同步修改引用它的链接。
5. Hero 的「精选电机」拖动行调整顺序。关联产品必填，专属图优先，否则使用产品主图；可覆盖当前轮播图 ALT。无图或未发布产品跳过，只有一项时隐藏翻页。统计文案独立维护，不会随单个产品的参数变化自动重算。
6. 产品目录支持全部、手动、分类。全部和分类自动纳入新发布的产品，默认按排序值和 ID；手动模式拖动选择顺序，并将默认排序设为「默认顺序」。可分别关掉视图切换、对比和排序。型号、重量、KV 升序，拉力降序。多个目录共享对比栏，排序和视图各自独立。询盘优先使用所选区块之后的表单，没有则回到页面第一张表单。
7. 「询盘管理」仅管理员和单独授予 `manage_drone_inquiries` 的用户可用。按联系人、邮箱、公司搜索，可叠加日期和状态筛选。打开编号查看详情、产品快照、来源与广告参数，修改待处理、已联系、跟进中、已成交或无效询盘，填写内部备注并保存。邮件失败后检查收件地址与 SMTP，再点击「保存并重新发送通知」。
8. 成功页使用「询盘提交成功」模板，可编辑标题、说明和返回链接；「网站设置」中选择此已发布页面，未选择时回退 `/submit-success/`。该模板自动添加 `noindex`。不在 URL 中附带客户资料。

## 区块及变更文件

每个下列目录都有 `block.json` 和 `render.php`，对应 `acf-json/group_likor_<目录名横杠改下划线>.json`。注册名为 `acf/<目录名>`。目录外共享样式和脚本，不为无交互的区块添加空文件。

- `blocks/drone-hero/`：首屏、卖点、认证、按钮、关联轮播和统计。默认锚点 `hero`。
- `blocks/motor-catalog/`：产品来源、列表、展示设置、脚注。`catalog`。
- `blocks/custom-motor/`：定制图文、视频、按钮。`oem`。
- `blocks/applications/`：应用卡片、图片布局、项目名、说明和链接。`applications`。
- `blocks/about-us/`：团队图片、图文、可选视频、按钮。`about`。
- `blocks/faq/`：问题和富文本答案。`faq`。
- `blocks/inquiry-form/`：联系说明、提交文案及异步表单。`quote`。

其余 4 个本地字段组：`group_likor_motor.json`（技术与媒体）、`group_likor_options.json`（网站设置）、`group_likor_success.json`（成功页）、`group_likor_seo.json`（页面搜索摘要）。在 ACF 后台改字段后要同步保存本地 JSON。不要只迁移字段定义而遗漏数据库或媒体。

主题文件清单：

- 修改 `functions.php`、`header.php`、`footer.php`、`inc/block-settings.php`：注册、公共导航及资源加载。新增 `template-submit-success.php`、`template-parts/dialogs.php`。
- 新增 `inc/components.php`、`inc/global-options.php`、`inc/svg.php`、`inc/post-types.php`、`inc/motor-functions.php`、`inc/inquiry-handler.php`、`inc/inquiry-admin.php`、`inc/migrate.php`。
- 修改 `assets/js/main.js`，新增 `assets/js/motors.js`、`video.js`、`applications.js`、`inquiry.js`、`success.js`。
- 修改 `package.json`、`src/input.css`、`src/css/theme.css`；新增 `src/css/site.css`、`src/landing.css`；生成 `assets/css/app.min.css`、`assets/css/landing.min.css`。

## 数据与提交链路

`get_drone_motor_data($post_id)` 是产品公共数据入口。批量查询产品并预加载附件，单次请求内复用数据。Hero 的 Post Object、目录的 Relationship 和分类查询都指向同一 `drone_motor`。PHP 直接渲染图片与卡片，并按 Post ID 去重输出安全 JSON。JS 不解析 `dd`，不按型号查找对象。详情和对比关联询盘时提交 ID；服务器再次查询已发布产品，保存 ID 和当时的型号、KV 快照。

前端请求 `admin-ajax.php`，动作 `likor_submit_inquiry`。服务端校验 nonce、来源、字段、蜜罐、关联产品，限制同一 IP 每 10 分钟 5 次和相同内容 10 分钟内重复提交。若有反向代理，请在受信代理层正确还原客户端地址。页面缓存不要长于表单 nonce 有效期。

询盘写入私有 `drone_inquiry` 后，WP-Cron 的 `likor_notify_inquiry` 调用 `wp_mail()`；通知收件邮箱留空时回退到公司邮箱。生产环境需正确配置 WP-Cron、网站域名发件邮箱和 SMTP。`sent` 仅表示邮件系统已接受，不代表到达收件箱。不要在日志或追踪工具记录客户资料。

成功响应使用当前标签页的一次性 `sessionStorage` 回执，有效期 60 秒。成功页消费后向 `dataLayer` 推送 `likor_inquiry_success` 和随机 `transaction_id`，并分发 `likor:inquiry-success` DOM 事件。选择其中一种接入 Google Ads / GA，避免重复计数。禁用浏览器存储时不触发，不影响提交。主题不加载广告脚本。

## 一次性迁移

在站点的 Local Shell 或已经配置好数据库连接的 WP-CLI 环境中，从 WordPress 根目录执行。先备份数据库和媒体。确认 `likor` 已启用、ACF 可用，源目录含 `index-v2.html`、`dronev2.js`、`assets/` 和 `certi/`。将管理员 ID 替换为目标站点的值。

```sh
wp likor import "/Volumes/SANDISK SSD/立奇/likor" --user=1 --front
```

仅首次导入且之前使用最新文章、没有指定首页时，`--front` 才会设置首页。不想切换时省略，并在「设置 → 阅读」选择静态首页。第一次导入创建 `drone-motors` 和 `submit-success` 页面；已有非导入页面占用同一 slug 时会停止。脚本使用来源标记，不覆盖已导入条目的人工修改、不执行静态 JS、不移动原始文件，也不会随网页访问执行。不要把此命令当作强制同步或更新命令。

## Tailwind 4

```sh
cd wp-content/themes/likor
npm ci
npm run build
# 开发时连续编译
npm run dev
```

公共样式由 `src/input.css` 构建，区块样式由 `src/landing.css` 构建。修改模板或 Tailwind 类后重新构建，发布两份压缩 CSS。
