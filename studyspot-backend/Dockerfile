FROM php:8.2-apache

RUN a2enmod rewrite proxy proxy_http proxy_balancer lbmethod_byrequests

RUN printf '<VirtualHost *:80>\n\
    DocumentRoot /var/www/html\n\
    ProxyPreserveHost On\n\
    <Proxy "balancer://backends">\n\
        BalancerMember http://backend1:80\n\
        BalancerMember http://backend2:80\n\
    </Proxy>\n\
    ProxyPass /api/ balancer://backends/api/\n\
    ProxyPassReverse /api/ balancer://backends/api/\n\
    ProxyPass /perfil.php balancer://backends/perfil.php\n\
    ProxyPassReverse /perfil.php balancer://backends/perfil.php\n\
    ProxyPass /admin.php balancer://backends/admin.php\n\
    ProxyPassReverse /admin.php balancer://backends/admin.php\n\
</VirtualHost>\n' > /etc/apache2/sites-available/000-default.conf
