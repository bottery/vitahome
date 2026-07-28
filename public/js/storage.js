/** Storage Central **/
const Storage = {
    set: function(key, value, ttlSeconds = null) {
        const item = {
            value: value,
            timestamp: new Date().getTime(),
            ttl: ttlSeconds ? ttlSeconds * 1000 : null
        };
        localStorage.setItem(key, JSON.stringify(item));
    },
    get: function(key) {
        const itemStr = localStorage.getItem(key);
        if (!itemStr) return null;
        try {
            const item = JSON.parse(itemStr);
            if (item.ttl && new Date().getTime() > item.timestamp + item.ttl) {
                localStorage.removeItem(key);
                return null;
            }
            return item.value;
        } catch(e) {
            return null;
        }
    },
    remove: function(key) {
        localStorage.removeItem(key);
    },
    clear: function() {
        localStorage.clear();
    }
};
