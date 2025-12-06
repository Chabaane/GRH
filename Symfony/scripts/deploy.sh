#!/bin/bash

# Variables
NAMESPACE="symfony-app"
DOCKER_USERNAME="chabaanefawzi"
APP_NAME="projet-hr"
IMAGE_TAG="latest"

echo "🚀 Déploiement de l'application Symfony sur Kubernetes..."

# 1. Construire et pousser l'image (optionnel)
read -p "Voulez-vous reconstruire et pousser l'image Docker ? (o/n) " -n 1 -r
echo
if [[ $REPLY =~ ^[Oo]$ ]]; then
    echo "🐳 Construction et push de l'image Docker..."
    docker build -t $DOCKER_USERNAME/$APP_NAME:$IMAGE_TAG .
    docker push $DOCKER_USERNAME/$APP_NAME:$IMAGE_TAG
fi

# 2. Créer le namespace
echo "📁 Création du namespace..."
kubectl apply -f k8s/namespace.yaml

# 3. Déployer MySQL
echo "🗄️  Déploiement de MySQL..."
kubectl apply -f k8s/mysql.yaml -n $NAMESPACE

# Attendre que MySQL soit prêt
echo "⏳ Attente du démarrage de MySQL (30 secondes)..."
sleep 30

# 4. Déployer MailCatcher
echo "📧 Déploiement de MailCatcher..."
kubectl apply -f k8s/mailcatcher.yaml -n $NAMESPACE

# 5. Déployer les configurations
echo "⚙️  Déploiement des configurations..."
kubectl apply -f k8s/configmap.yaml -n $NAMESPACE
kubectl apply -f k8s/secret.yaml -n $NAMESPACE

# 6. Déployer l'application Symfony
echo "🖥️  Déploiement de l'application Symfony..."
kubectl apply -f k8s/app.yaml -n $NAMESPACE

# 7. Déployer le service
echo "🌐 Déploiement du service..."
kubectl apply -f k8s/service.yaml -n $NAMESPACE

# 8. Vérifier le déploiement
echo "📊 Vérification du déploiement..."
kubectl get all -n $NAMESPACE

# 9. Attendre que le pod soit prêt
echo "⏳ Attente du démarrage de l'application..."
for i in {1..30}; do
    POD_READY=$(kubectl get pods -n $NAMESPACE -l app=symfony-app -o jsonpath='{.items[0].status.containerStatuses[0].ready}' 2>/dev/null)
    if [ "$POD_READY" = "true" ]; then
        echo "✅ Pod Symfony est prêt et fonctionnel!"
        break
    fi

    POD_STATUS=$(kubectl get pods -n $NAMESPACE -l app=symfony-app -o jsonpath='{.items[0].status.phase}' 2>/dev/null)
    if [ "$POD_STATUS" = "Failed" ] || [ "$POD_STATUS" = "Error" ]; then
        echo "❌ Pod en échec. Vérification des logs..."
        kubectl logs -n $NAMESPACE -l app=symfony-app --tail=50
        exit 1
    fi

    echo -n "."
    sleep 5
done

echo ""
echo "🎉 DÉPLOIEMENT TERMINÉ !"
echo ""
echo "🔗 Méthodes d'accès :"
echo ""

# Afficher les ports NodePort
SERVICE_INFO=$(kubectl get svc -n $NAMESPACE symfony-service -o jsonpath='{.spec.ports[0].nodePort}')
if [ ! -z "$SERVICE_INFO" ]; then
    echo "1. Via NodePort :"
    echo "   ➡️  http://<node-ip>:$SERVICE_INFO"
    echo ""
fi

echo "2. Via port-forward (recommandé pour le test) :"
echo "   kubectl port-forward -n $NAMESPACE service/symfony-service 8080:80"
echo "   ➡️  Ouvrez http://localhost:8080"
echo ""
echo "3. Via MailCatcher :"
echo "   kubectl port-forward -n $NAMESPACE deployment/mailcatcher 1080:1080"
echo "   ➡️  Ouvrez http://localhost:1080"
echo ""
echo "📝 Commandes utiles :"
echo "   - Logs : kubectl logs -n $NAMESPACE -l app=symfony-app --tail=50 -f"
echo "   - Shell : kubectl exec -n $NAMESPACE -it <pod-name> -- /bin/bash"
echo "   - Redémarrer : kubectl rollout restart deployment symfony-app -n $NAMESPACE"