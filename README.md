# IP签名档源码
<h2>说在前面</h2>
自从论坛IP签名档开放以来，访问量达到1806287，一百八十多万，由于证书过期和懒得维护。今特开源。
<h2>演示效果</h2>
<img src="https://i.loli.net/2019/07/16/5d2d5b1a11c8724579.png" alt="" width="550" height="250" class="alignnone size-full wp-image-862" />
<h2>原帖地址</h2>
https://www.xhboke.com/858.html
<h2>修复</h2>
<h3>2026.10.12<h3>
<p>- 兼容 php8.0 及以上版本</p>
<p>- 修复 `$_GET['s']`、`HTTP_USER_AGENT` 等参数缺失时的 PHP 警告。</p>
<p>- 使用 `__DIR__` 定位资源文件，避免工作目录变化导致字体/图片找不到。</p>
<p>- 对 UA 解析、Base64 解码、GD 初始化及外部请求增加错误处理。</p>
<p>- 增加 IP 归属地显示，使用 `https://ipwho.is/` 查询国家/地区/城市。</p>
<p>- 不信任 `X-Forwarded-For` 等可伪造请求头，默认显示连接到服务器的 `REMOTE_ADDR`。</p>
<p>- 对私有/保留 IP 不调用公网归属地服务。</p>
<h3>2020.10.20<h3>
<p>修复api，使用淘宝api获取ip，使用中华万年历api获取位置预测气温</p>
<h3>2020.04.22<h3>
<p>时隔两年，新增天气</p>
<p>修复部分ua无法解析</p>
<p>效果：https://xhboke.com/news/?s=6L+Z5piv5ryU56S65pWI5p6c77yM6L+Z6YeM5paH5a2X5Y+v5Lul5pS55Y+Y</p>
<h3>2019.7.16<h3>
<p>修复并发量限制</p>
<p>测试CentOS+PHP7.2</p>
<h3>2018.6.11<h3>
$url="http://ip.taobao.com/service/getIpInfo.php?ip=".$ip; <br>
$country = $data['data']['country']; <br>
$region = $data['data']['region']; <br>
$city = $data['data']['city'];
<h3>感谢<h3>
https://github.com/ua-parser/uap-php