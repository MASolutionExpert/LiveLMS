{% if tool.description %}
<p
    class="lead"
    dir="auto"
>{{ tool.description|e|nl2br }}</p>
{% endif %}

<div class="embed-responsive embed-responsive-4by3">
    <iframe
            src="{{ launch_url }}"
            title="{{ tool.title|default('LTI')|e }}"
            class="plugin-ims-lti-iframe"
            style="width: 100%; min-height: min(700px, 85vh); border: 0;"
    ></iframe>
</div>
